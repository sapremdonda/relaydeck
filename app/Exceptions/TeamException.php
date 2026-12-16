<?php

namespace App\Exceptions;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * A team-management action that is not allowed in the current state,
 * e.g. removing the owner or inviting someone who already has an account.
 */
class TeamException extends RuntimeException
{
    public function __construct(string $message, public readonly string $field = 'email')
    {
        parent::__construct($message);
    }

    public function render(Request $request): RedirectResponse
    {
        return back()->withErrors([$this->field => $this->getMessage()]);
    }
}
