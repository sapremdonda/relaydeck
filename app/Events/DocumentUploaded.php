<?php

namespace App\Events;

use App\Enums\ActorType;
use App\Models\Document;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DocumentUploaded implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly Document $document,
        public readonly ActorType $actorType,
        public readonly bool $replacedPrevious,
    ) {}
}
