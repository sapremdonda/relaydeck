<?php

namespace App\Events;

use App\Enums\ActorType;
use App\Enums\ClientStage;
use App\Models\Client;
use App\Models\User;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired after a card's stage change has been committed.
 *
 * `$from` is null when the card was just created (enrolled into `invited`).
 */
class ClientStageChanged implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly Client $client,
        public readonly ?ClientStage $from,
        public readonly ClientStage $to,
        public readonly ActorType $actorType,
        public readonly ?User $actor = null,
        public readonly bool $forced = false,
    ) {}
}
