<?php

namespace App\Console\Commands;

use App\Models\Workspace;
use App\Notifications\BillingAlert;
use Illuminate\Console\Command;

class SendTrialReminders extends Command
{
    protected $signature = 'relaydeck:trial-reminders';

    protected $description = 'E-mail owners whose free trial ends in three days and who have not subscribed';

    public function handle(): int
    {
        if (! config('relaydeck.billing.enabled')) {
            return self::SUCCESS;
        }

        $sent = 0;

        // Runs daily, so each trial passes through this 24-hour window exactly once.
        Workspace::query()
            ->whereBetween('trial_ends_at', [now()->addDays(2), now()->addDays(3)])
            ->with('owner')
            ->each(function (Workspace $workspace) use (&$sent) {
                if (! $workspace->owner || $workspace->currentSubscription()?->grantsAccess()) {
                    return;
                }

                $workspace->owner->notify(new BillingAlert(BillingAlert::TRIAL_ENDING, $workspace));
                $sent++;
            });

        $this->components->info("Sent {$sent} trial reminder(s).");

        return self::SUCCESS;
    }
}
