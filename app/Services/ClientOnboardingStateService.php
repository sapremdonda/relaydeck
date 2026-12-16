<?php

namespace App\Services;

use App\Enums\ActivityEvent;
use App\Enums\ActorType;
use App\Enums\ChecklistItemStatus;
use App\Enums\ClientStage;
use App\Events\ClientStageChanged;
use App\Exceptions\StageTransitionException;
use App\Models\ChecklistItem;
use App\Models\Client;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The onboarding state machine.
 *
 * Every stage change in RelayDeck goes through this class, whether it comes
 * from a drag on the board, a client opening their portal, the final upload
 * landing, or a rejection sending the card back. It:
 *
 *  - validates the move against ClientStage::allowedTransitions(),
 *  - enforces the checklist guard for `under_review` and `approved`
 *    (bypassable with an explicit force override, which is logged),
 *  - keeps card ordering within each column consistent,
 *  - writes an activity_logs entry for every transition, and
 *  - dispatches ClientStageChanged once the transaction has committed,
 *    which is what drives the queued e-mails and notifications.
 *
 * All mutations take a row lock on the client so concurrent requests (two
 * team members dragging, or a drag racing a portal upload) are serialised.
 */
class ClientOnboardingStateService
{
    public function __construct(private readonly ActivityLogger $activity) {}

    /**
     * Create a new client card in the `invited` column with its checklist.
     *
     * Fires ClientStageChanged(null → invited), which queues the portal e-mail.
     *
     * @param  array{name: string, email: string, company_name?: ?string, phone?: ?string, notes?: ?string}  $attributes
     * @param  list<array{title: string, description?: ?string, is_required?: bool}>  $checklist
     */
    public function enroll(Workspace $workspace, array $attributes, array $checklist, User $actor): Client
    {
        return DB::transaction(function () use ($workspace, $attributes, $checklist, $actor) {
            $client = new Client([
                ...array_intersect_key($attributes, array_flip(['name', 'email', 'company_name', 'phone', 'notes'])),
                'workspace_id' => $workspace->id,
                'created_by' => $actor->id,
            ]);
            $client->stage = ClientStage::Invited;
            $client->stage_changed_at = now();
            $client->position = 0;
            $client->save();

            foreach (array_values($checklist) as $index => $item) {
                $client->checklistItems()->create([
                    'title' => $item['title'],
                    'description' => $item['description'] ?? null,
                    'is_required' => (bool) ($item['is_required'] ?? true),
                    'position' => $index,
                ]);
            }

            // New cards go to the top of the Invited column.
            $this->placeInColumn($client, 0);

            $this->activity->log(
                $client,
                ActivityEvent::ClientCreated,
                sprintf('%s added %s to the board.', $actor->name, $client->name),
                user: $actor,
                properties: ['stage' => ClientStage::Invited->value, 'checklist_items' => count($checklist)],
            );

            event(new ClientStageChanged($client, null, ClientStage::Invited, ActorType::User, $actor));

            return $client;
        });
    }

    /**
     * Move a card to another stage.
     *
     * @param  int|null  $position  Zero-based index in the target column; null appends.
     *
     * @throws StageTransitionException
     */
    public function transition(
        Client $client,
        ClientStage $target,
        ?User $actor = null,
        bool $forceOverride = false,
        ?int $position = null,
        ?ActorType $actorType = null,
        ?string $reason = null,
        array $context = [],
    ): Client {
        $actorType ??= $actor ? ActorType::User : ActorType::System;

        $fresh = DB::transaction(function () use ($client, $target, $actor, $forceOverride, $position, $actorType, $reason, $context) {
            /** @var Client $locked */
            $locked = Client::query()->lockForUpdate()->findOrFail($client->getKey());
            $from = $locked->stage;

            // Dropping a card back into its own column is a reorder, not a transition.
            if ($from === $target) {
                if ($position !== null) {
                    $this->placeInColumn($locked, $position);
                }

                return $locked;
            }

            if (! $from->canTransitionTo($target)) {
                throw StageTransitionException::notAllowed($locked, $target);
            }

            $blockers = $this->blockersFor($locked, $target);

            if ($blockers->isNotEmpty() && ! $forceOverride) {
                throw StageTransitionException::checklistIncomplete($locked, $target, $blockers);
            }

            $locked->stage = $target;
            $locked->stage_changed_at = now();

            if ($target === ClientStage::Invited) {
                // Re-inviting must hand the client a link that still works.
                $locked->extendPortalToken();
            }

            $locked->save();
            $this->placeInColumn($locked, $position);

            $forced = $blockers->isNotEmpty();

            $this->activity->log(
                $locked,
                ActivityEvent::StageTransitioned,
                $this->describeTransition($locked, $from, $target, $actor, $actorType, $forced),
                user: $actor,
                actorType: $actorType,
                properties: array_filter([
                    'from' => $from->value,
                    'to' => $target->value,
                    'forced' => $forced ?: null,
                    'override_reason' => $forced ? $reason : null,
                    'bypassed_items' => $forced ? $blockers->map->only(['id', 'title'])->values()->all() : null,
                    ...$context,
                ], fn ($value) => $value !== null),
            );

            event(new ClientStageChanged($locked, $from, $target, $actorType, $actor, $forced));

            return $locked;
        });

        // Keep the caller's instance in sync with what was persisted.
        $client->setRawAttributes($fresh->getAttributes(), true);

        return $client;
    }

    /**
     * Whether a move is legal and would pass the guard, without performing it.
     */
    public function canTransition(Client $client, ClientStage $target): bool
    {
        return $client->stage->canTransitionTo($target)
            && $this->blockersFor($client, $target)->isEmpty();
    }

    /**
     * Checklist items that block entry into the given stage.
     *
     *  - under_review: every required item needs a file that has not been rejected.
     *  - approved:     every required item must have been approved by the team.
     *
     * @return Collection<int, ChecklistItem>
     */
    public function blockersFor(Client $client, ClientStage $target): Collection
    {
        return match ($target) {
            ClientStage::UnderReview => $client->missingRequiredItems(),
            ClientStage::Approved => $client->unapprovedRequiredItems(),
            default => new Collection,
        };
    }

    /**
     * Record that the client opened their portal.
     *
     * The first visit is logged, and a card still in `invited` moves to
     * `docs_pending` because the client is now engaged.
     */
    public function recordPortalVisit(Client $client): Client
    {
        $firstVisit = $client->portal_last_viewed_at === null;

        $client->forceFill(['portal_last_viewed_at' => now()])->saveQuietly();

        if ($firstVisit) {
            $this->activity->log(
                $client,
                ActivityEvent::PortalOpened,
                sprintf('%s opened the client portal for the first time.', $client->name),
                actorType: ActorType::Client,
            );
        }

        if ($client->stage === ClientStage::Invited) {
            $this->transition($client, ClientStage::DocsPending, actorType: ActorType::Client, context: ['trigger' => 'portal_opened']);
        }

        return $client;
    }

    /**
     * Re-evaluate automatic transitions after the checklist changed
     * (upload, approval, rejection, item added or removed).
     *
     *  - invited      → docs_pending  when the client starts uploading.
     *  - docs_pending → under_review  when the final required file lands.
     *  - under_review → docs_pending  when a required item is no longer satisfied
     *                                 (rejected file, new required item).
     *
     * Cards in `approved` and `live` are never moved automatically.
     */
    public function reconcileChecklist(Client $client, ActorType $actorType, ?User $actor = null): Client
    {
        return DB::transaction(function () use ($client, $actorType, $actor) {
            /** @var Client $locked */
            $locked = Client::query()->lockForUpdate()->findOrFail($client->getKey());

            if ($locked->stage === ClientStage::Invited && $actorType === ActorType::Client) {
                $this->transition($locked, ClientStage::DocsPending, actorType: ActorType::Client, context: ['trigger' => 'document_uploaded']);
            }

            if ($locked->stage === ClientStage::DocsPending && $this->isReadyForReview($locked)) {
                $this->transition($locked, ClientStage::UnderReview, actor: $actor, actorType: ActorType::System, context: ['trigger' => 'checklist_complete']);
            } elseif ($locked->stage === ClientStage::UnderReview && ! $locked->hasAllRequiredUploads()) {
                $this->transition($locked, ClientStage::DocsPending, actor: $actor, actorType: ActorType::System, context: ['trigger' => 'checklist_reopened']);
            }

            $client->setRawAttributes($locked->getAttributes(), true);

            return $client;
        });
    }

    /**
     * All required items have an acceptable file and at least one file exists,
     * so a checklist with no required items does not jump to review on its own.
     */
    public function isReadyForReview(Client $client): bool
    {
        if (! $client->hasAllRequiredUploads()) {
            return false;
        }

        return $client->checklistItems()
            ->whereIn('status', [ChecklistItemStatus::Uploaded->value, ChecklistItemStatus::Approved->value])
            ->exists();
    }

    /**
     * Put the card at $position in its current column and renumber the column.
     *
     * Columns hold at most a few hundred cards per workspace, so renumbering the
     * affected column inside the transaction keeps ordering gap-free and simple.
     */
    private function placeInColumn(Client $client, ?int $position): void
    {
        $ids = Client::query()
            ->where('workspace_id', $client->workspace_id)
            ->where('stage', $client->stage->value)
            ->whereKeyNot($client->getKey())
            ->orderBy('position')
            ->orderBy('id')
            ->lockForUpdate()
            ->pluck('id')
            ->all();

        $index = $position === null ? count($ids) : max(0, min($position, count($ids)));
        array_splice($ids, $index, 0, [$client->getKey()]);

        $current = Client::query()->whereKey($ids)->pluck('position', 'id');

        foreach ($ids as $newPosition => $id) {
            if ((int) $current[$id] !== $newPosition) {
                Client::query()->whereKey($id)->update(['position' => $newPosition]);
            }
        }

        $client->position = $index;
        $client->syncOriginalAttribute('position');
    }

    private function describeTransition(
        Client $client,
        ClientStage $from,
        ClientStage $to,
        ?User $actor,
        ActorType $actorType,
        bool $forced,
    ): string {
        $who = match ($actorType) {
            ActorType::User => $actor?->name ?? 'A team member',
            ActorType::Client => $client->name,
            ActorType::System => 'RelayDeck',
        };

        return sprintf(
            '%s moved the card from %s to %s%s.',
            $who,
            $from->label(),
            $to->label(),
            $forced ? ' (checklist guard overridden)' : '',
        );
    }
}
