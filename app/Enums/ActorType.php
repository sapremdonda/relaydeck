<?php

namespace App\Enums;

enum ActorType: string
{
    /** A signed-in workspace member. */
    case User = 'user';

    /** The external client acting through the magic-link portal. */
    case Client = 'client';

    /** Automation: listeners, jobs and scheduled commands. */
    case System = 'system';
}
