<?php

use App\Enums\ChecklistItemStatus;
use App\Enums\ClientStage;
use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/*
|--------------------------------------------------------------------------
| RelayDeck helpers
|--------------------------------------------------------------------------
*/

/**
 * Create a workspace owner and a client card with a checklist.
 *
 * @return array{0: User, 1: Client}
 */
function ownerWithClient(ClientStage $stage = ClientStage::DocsPending, int $required = 2, int $optional = 1): array
{
    $owner = User::factory()->create();

    $client = Client::factory()
        ->for($owner->workspace)
        ->inStage($stage)
        ->withChecklist($required, $optional)
        ->create();

    return [$owner->fresh(), $client->fresh()];
}

function setItemStatus(Client $client, ChecklistItemStatus $status, bool $requiredOnly = true): void
{
    $client->checklistItems()
        ->when($requiredOnly, fn ($q) => $q->where('is_required', true))
        ->get()
        ->each(fn ($item) => $item->forceFill(['status' => $status])->save());
}
