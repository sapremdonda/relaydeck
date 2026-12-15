<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Raised when an upload or review is attempted on a checklist that is closed,
 * either because the card has moved past review or the item is already approved.
 */
class ChecklistLockedException extends RuntimeException
{
    public function render(Request $request): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson() && ! $request->header('X-Inertia')) {
            return response()->json(['message' => $this->getMessage(), 'code' => 'checklist_locked'], 422);
        }

        return back()->withErrors(['file' => $this->getMessage()]);
    }
}
