<?php

namespace App\Services;

use App\Enums\ActivityEvent;
use App\Enums\ActorType;
use App\Enums\ChecklistItemStatus;
use App\Events\ChecklistItemReviewed;
use App\Exceptions\ChecklistLockedException;
use App\Models\ChecklistItem;
use App\Models\Client;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Team-side checklist management: add / remove items, approve / reject files.
 * Every change is logged and handed back to the state machine so the card's
 * stage stays consistent with its checklist.
 */
class ChecklistService
{
    public function __construct(
        private readonly ClientOnboardingStateService $state,
        private readonly ActivityLogger $activity,
    ) {}

    /**
     * @param  array{title: string, description?: ?string, is_required?: bool}  $data
     */
    public function addItem(Client $client, array $data, User $user): ChecklistItem
    {
        $this->assertOpen($client);

        return DB::transaction(function () use ($client, $data, $user) {
            $item = $client->checklistItems()->create([
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'is_required' => (bool) ($data['is_required'] ?? true),
                'position' => (int) $client->checklistItems()->max('position') + 1,
            ]);

            $this->activity->log(
                $client,
                ActivityEvent::ChecklistItemAdded,
                sprintf('%s requested "%s"%s.', $user->name, $item->title, $item->is_required ? '' : ' (optional)'),
                user: $user,
                item: $item,
            );

            $this->state->reconcileChecklist($client, ActorType::User, $user);

            return $item;
        });
    }

    public function removeItem(ChecklistItem $item, User $user): void
    {
        $client = $item->client;
        $this->assertOpen($client);

        DB::transaction(function () use ($item, $client, $user) {
            $this->activity->log(
                $client,
                ActivityEvent::ChecklistItemRemoved,
                sprintf('%s removed "%s" from the checklist.', $user->name, $item->title),
                user: $user,
                properties: ['title' => $item->title, 'documents' => $item->documents()->count()],
            );

            // Delete through Eloquent so each stored file is purged as well.
            $item->documents()->get()->each->delete();
            $item->delete();

            $this->state->reconcileChecklist($client, ActorType::User, $user);
        });
    }

    public function approve(ChecklistItem $item, User $reviewer): ChecklistItem
    {
        $client = $item->client;
        $this->assertOpen($client);

        if ($item->status === ChecklistItemStatus::Approved) {
            return $item;
        }

        if ($item->status !== ChecklistItemStatus::Uploaded) {
            throw new ChecklistLockedException(sprintf('"%s" has no file awaiting review.', $item->title));
        }

        return DB::transaction(function () use ($item, $client, $reviewer) {
            $item->forceFill([
                'status' => ChecklistItemStatus::Approved,
                'rejection_note' => null,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
            ])->save();

            $this->activity->log(
                $client,
                ActivityEvent::DocumentApproved,
                sprintf('%s approved "%s".', $reviewer->name, $item->title),
                user: $reviewer,
                item: $item,
                properties: ['document' => $item->currentDocument?->uuid],
            );

            event(new ChecklistItemReviewed($item, $reviewer));

            $this->state->reconcileChecklist($client, ActorType::User, $reviewer);

            return $item;
        });
    }

    public function reject(ChecklistItem $item, User $reviewer, string $note): ChecklistItem
    {
        $client = $item->client;
        $this->assertOpen($client);

        if (! $item->status->hasAcceptableFile()) {
            throw new ChecklistLockedException(sprintf('"%s" has no file to reject.', $item->title));
        }

        return DB::transaction(function () use ($item, $client, $reviewer, $note) {
            $item->forceFill([
                'status' => ChecklistItemStatus::Rejected,
                'rejection_note' => $note,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
            ])->save();

            $this->activity->log(
                $client,
                ActivityEvent::DocumentRejected,
                sprintf('%s rejected "%s": %s', $reviewer->name, $item->title, $note),
                user: $reviewer,
                item: $item,
                properties: ['document' => $item->currentDocument?->uuid, 'note' => $note],
            );

            event(new ChecklistItemReviewed($item, $reviewer));

            // A rejected required file sends an under_review card back to docs_pending.
            $this->state->reconcileChecklist($client, ActorType::User, $reviewer);

            return $item;
        });
    }

    private function assertOpen(Client $client): void
    {
        if (! $client->stage->checklistIsOpen()) {
            throw new ChecklistLockedException(sprintf(
                'The checklist is locked while the card is in "%s". Move it back to Under Review to make changes.',
                $client->stage->label(),
            ));
        }
    }
}
