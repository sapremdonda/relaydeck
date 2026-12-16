<?php

use App\Http\Controllers\Board\BoardController;
use App\Http\Controllers\Board\ChecklistItemController;
use App\Http\Controllers\Board\ClientController;
use App\Http\Controllers\Board\ClientStageController;
use App\Http\Controllers\Board\DocumentController;
use App\Http\Controllers\Board\PortalLinkController;
use App\Http\Controllers\Portal\PortalController;
use App\Http\Controllers\Portal\PortalDocumentController;
use App\Http\Controllers\Portal\PortalUploadController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Team\InvitationController;
use App\Http\Controllers\Team\TeamController;
use App\Http\Controllers\Team\WorkspaceController;
use App\Http\Middleware\EnsureUserHasWorkspace;
use App\Http\Middleware\ResolvePortalClient;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
    ]);
});

/*
|--------------------------------------------------------------------------
| Team area (authenticated)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/workspace/create', [WorkspaceController::class, 'create'])->name('workspace.create');
    Route::post('/workspace', [WorkspaceController::class, 'store'])->name('workspace.store');
});

Route::middleware(['auth', 'verified', EnsureUserHasWorkspace::class])->group(function () {
    Route::redirect('/dashboard', '/board')->name('dashboard');

    Route::get('/team', [TeamController::class, 'index'])->name('team.index');
    Route::patch('/team/workspace', [WorkspaceController::class, 'update'])->name('team.workspace.update');
    Route::post('/team/invitations', [TeamController::class, 'invite'])->name('team.invitations.store');
    Route::post('/team/invitations/{invitation}/resend', [TeamController::class, 'resendInvitation'])->name('team.invitations.resend');
    Route::delete('/team/invitations/{invitation}', [TeamController::class, 'revokeInvitation'])->name('team.invitations.destroy');
    Route::delete('/team/members/{member}', [TeamController::class, 'removeMember'])->name('team.members.destroy');
    Route::post('/team/members/{member}/owner', [TeamController::class, 'transferOwnership'])->name('team.members.owner');

    Route::get('/board', [BoardController::class, 'index'])->name('board.index');

    Route::prefix('board')->name('board.')->scopeBindings()->group(function () {
        Route::post('/clients', [ClientController::class, 'store'])->name('clients.store');
        Route::get('/clients/{client}', [ClientController::class, 'show'])->name('clients.show');
        Route::patch('/clients/{client}', [ClientController::class, 'update'])->name('clients.update');
        Route::delete('/clients/{client}', [ClientController::class, 'destroy'])->name('clients.destroy');

        Route::patch('/clients/{client}/stage', [ClientStageController::class, 'update'])->name('clients.stage');
        Route::post('/clients/{client}/portal-link', [PortalLinkController::class, 'store'])->name('clients.portal-link');

        Route::post('/clients/{client}/items', [ChecklistItemController::class, 'store'])->name('items.store');
        Route::delete('/clients/{client}/items/{checklistItem}', [ChecklistItemController::class, 'destroy'])->name('items.destroy');
        Route::post('/clients/{client}/items/{checklistItem}/upload', [ChecklistItemController::class, 'upload'])->name('items.upload');
        Route::post('/clients/{client}/items/{checklistItem}/approve', [ChecklistItemController::class, 'approve'])->name('items.approve');
        Route::post('/clients/{client}/items/{checklistItem}/reject', [ChecklistItemController::class, 'reject'])->name('items.reject');

        Route::get('/documents/{document}', [DocumentController::class, 'show'])->name('documents.show');
    });
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Team invitations work for guests (new accounts) and signed-in users.
Route::get('/invitations/{token}', [InvitationController::class, 'show'])
    ->where('token', '[a-f0-9]{64}')->middleware('throttle:portal')->name('invitations.show');
Route::post('/invitations/{token}', [InvitationController::class, 'accept'])
    ->where('token', '[a-f0-9]{64}')->middleware('throttle:portal')->name('invitations.accept');

/*
|--------------------------------------------------------------------------
| Client portal (passwordless magic link)
|--------------------------------------------------------------------------
*/

Route::prefix('portal/{token}')
    ->name('portal.')
    ->where(['token' => '[A-Za-z0-9]{64}'])
    ->middleware(['throttle:portal', ResolvePortalClient::class])
    ->group(function () {
        Route::get('/', [PortalController::class, 'show'])->name('show');
        Route::post('/items/{checklistItem}/upload', [PortalUploadController::class, 'store'])
            ->middleware('throttle:portal-uploads')
            ->name('items.upload');
        Route::get('/documents/{document}', [PortalDocumentController::class, 'show'])->name('documents.show');
    });

require __DIR__.'/auth.php';
