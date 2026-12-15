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
    Route::redirect('/dashboard', '/board')->name('dashboard');

    Route::get('/board', [BoardController::class, 'index'])->name('board.index');

    Route::prefix('board')->name('board.')->scopeBindings()->group(function () {
        Route::post('/clients', [ClientController::class, 'store'])->name('clients.store');
        Route::get('/clients/{client}', [ClientController::class, 'show'])->name('clients.show');
        Route::delete('/clients/{client}', [ClientController::class, 'destroy'])->name('clients.destroy');

        Route::patch('/clients/{client}/stage', [ClientStageController::class, 'update'])->name('clients.stage');
        Route::post('/clients/{client}/portal-link', [PortalLinkController::class, 'store'])->name('clients.portal-link');

        Route::post('/clients/{client}/items', [ChecklistItemController::class, 'store'])->name('items.store');
        Route::delete('/clients/{client}/items/{checklistItem}', [ChecklistItemController::class, 'destroy'])->name('items.destroy');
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
