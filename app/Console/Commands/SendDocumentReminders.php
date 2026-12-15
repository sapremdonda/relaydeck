<?php

namespace App\Console\Commands;

use App\Jobs\SendDocumentReminder;
use App\Models\Client;
use Illuminate\Console\Command;

class SendDocumentReminders extends Command
{
    protected $signature = 'relaydeck:send-reminders {--dry-run : List the clients that would be reminded without queuing anything}';

    protected $description = 'Queue reminder e-mails for cards stuck in docs_pending longer than the configured threshold';

    public function handle(): int
    {
        $hours = config('relaydeck.reminders.stale_after_hours');
        $queued = 0;

        Client::query()
            ->dueForReminder()
            ->select(['id', 'name', 'email', 'stage_changed_at'])
            ->chunkById(200, function ($clients) use (&$queued) {
                foreach ($clients as $client) {
                    if ($this->option('dry-run')) {
                        $this->line(sprintf('  #%d %s <%s> (in docs_pending since %s)', $client->id, $client->name, $client->email, $client->stage_changed_at->toDateTimeString()));
                    } else {
                        SendDocumentReminder::dispatch($client->id);
                    }

                    $queued++;
                }
            });

        $this->components->info(sprintf(
            '%s %d %s stuck in docs_pending for over %d hours.',
            $this->option('dry-run') ? 'Found' : 'Queued reminders for',
            $queued,
            $queued === 1 ? 'client' : 'clients',
            $hours,
        ));

        return self::SUCCESS;
    }
}
