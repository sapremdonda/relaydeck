<?php

namespace App\Events;

use App\Models\ChecklistItem;
use App\Models\User;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired after a team member approves or rejects a checklist item's file.
 */
class ChecklistItemReviewed implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly ChecklistItem $item,
        public readonly User $reviewer,
    ) {}
}
