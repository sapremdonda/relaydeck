<?php

use App\Enums\ActivityEvent;
use App\Enums\ClientStage;
use App\Jobs\SendDocumentReminder;
use App\Mail\DocumentReminderMail;
use App\Models\Client;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;

test('the scheduler queues reminders only for cards stuck in docs_pending over 48 hours', function () {
    Queue::fake();
    $owner = User::factory()->create();

    $stale = Client::factory()->for($owner->workspace)->inStage(ClientStage::DocsPending, now()->subHours(49))->withChecklist(1, 0)->create();
    $fresh = Client::factory()->for($owner->workspace)->inStage(ClientStage::DocsPending, now()->subHours(47))->withChecklist(1, 0)->create();
    $otherStage = Client::factory()->for($owner->workspace)->inStage(ClientStage::UnderReview, now()->subDays(5))->withChecklist(1, 0)->create();
    $recentlyReminded = Client::factory()->for($owner->workspace)->inStage(ClientStage::DocsPending, now()->subDays(5))->withChecklist(1, 0)->create();
    $recentlyReminded->forceFill(['last_reminder_sent_at' => now()->subHours(10)])->save();

    $this->artisan('relaydeck:send-reminders')->assertSuccessful();

    Queue::assertPushed(SendDocumentReminder::class, 1);
    Queue::assertPushed(SendDocumentReminder::class, fn ($job) => $job->clientId === $stale->id);
});

test('the reminder job e-mails outstanding items, stamps the card and logs it', function () {
    Mail::fake();
    [, $client] = ownerWithClient(ClientStage::DocsPending, required: 2, optional: 1);
    $client->forceFill(['stage_changed_at' => now()->subHours(72)])->save();

    (new SendDocumentReminder($client->id))->handle(app(ActivityLogger::class));

    Mail::assertSent(DocumentReminderMail::class, fn ($mail) => $mail->hasTo($client->email) && $mail->outstanding->count() === 2);

    expect($client->fresh()->last_reminder_sent_at)->not->toBeNull()
        ->and($client->activityLogs()->where('event', ActivityEvent::ReminderSent)->exists())->toBeTrue();

    // Running again inside the window sends nothing.
    (new SendDocumentReminder($client->id))->handle(app(ActivityLogger::class));
    Mail::assertSent(DocumentReminderMail::class, 1);
});

test('the reminder job skips cards that moved on before it ran', function () {
    Mail::fake();
    [, $client] = ownerWithClient(ClientStage::UnderReview);
    $client->forceFill(['stage_changed_at' => now()->subHours(72)])->save();

    (new SendDocumentReminder($client->id))->handle(app(ActivityLogger::class));

    Mail::assertNothingSent();
});
