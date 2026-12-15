<?php

namespace App\Exceptions;

use App\Enums\ClientStage;
use App\Models\ChecklistItem;
use App\Models\Client;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Raised when a stage transition is rejected by the state machine.
 *
 * Rendered as a 422 JSON payload for API / XHR requests (the Kanban store uses
 * `code`, `blockers` and `can_force` to roll back and offer an override), and
 * as a validation-style redirect for regular Inertia form submissions.
 */
class StageTransitionException extends RuntimeException
{
    public const NOT_ALLOWED = 'transition_not_allowed';

    public const CHECKLIST_INCOMPLETE = 'checklist_incomplete';

    public const FORCE_NOT_PERMITTED = 'force_not_permitted';

    /**
     * @param  list<array{id: int, title: string, status: string}>  $blockers
     */
    public function __construct(
        string $message,
        public readonly string $reason,
        public readonly Client $client,
        public readonly ClientStage $target,
        public readonly array $blockers = [],
    ) {
        parent::__construct($message);
    }

    public static function notAllowed(Client $client, ClientStage $target): self
    {
        return new self(
            sprintf('A card cannot move from "%s" to "%s".', $client->stage->label(), $target->label()),
            self::NOT_ALLOWED,
            $client,
            $target,
        );
    }

    /**
     * @param  iterable<ChecklistItem>  $items
     */
    public static function checklistIncomplete(Client $client, ClientStage $target, iterable $items): self
    {
        $blockers = [];
        foreach ($items as $item) {
            $blockers[] = ['id' => $item->id, 'title' => $item->title, 'status' => $item->status->value];
        }

        $requirement = $target === ClientStage::Approved ? 'approved' : 'uploaded';

        return new self(
            sprintf(
                '%d required checklist %s must be %s before moving to "%s".',
                count($blockers),
                count($blockers) === 1 ? 'item' : 'items',
                $requirement,
                $target->label(),
            ),
            self::CHECKLIST_INCOMPLETE,
            $client,
            $target,
            $blockers,
        );
    }

    public static function forceNotPermitted(Client $client, ClientStage $target): self
    {
        return new self(
            'Only the workspace owner can override the checklist guard.',
            self::FORCE_NOT_PERMITTED,
            $client,
            $target,
        );
    }

    public function isOverridable(): bool
    {
        return $this->reason === self::CHECKLIST_INCOMPLETE;
    }

    public function render(Request $request): JsonResponse|RedirectResponse
    {
        $canForce = $this->isOverridable() && (bool) $request->user()?->can('forceTransition', $this->client);

        if ($request->expectsJson() && ! $request->header('X-Inertia')) {
            return response()->json([
                'message' => $this->getMessage(),
                'code' => $this->reason,
                'client_id' => $this->client->id,
                'from' => $this->client->stage->value,
                'to' => $this->target->value,
                'blockers' => $this->blockers,
                'can_force' => $canForce,
            ], 422);
        }

        return back()->withErrors(['stage' => $this->getMessage()]);
    }
}
