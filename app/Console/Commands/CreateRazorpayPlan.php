<?php

namespace App\Console\Commands;

use App\Services\Billing\RazorpayClient;
use App\Support\Money;
use Illuminate\Console\Command;

class CreateRazorpayPlan extends Command
{
    protected $signature = 'relaydeck:razorpay-plan';

    protected $description = 'Create the RelayDeck subscription plan in your Razorpay account and print its id';

    public function handle(RazorpayClient $razorpay): int
    {
        $plan = config('relaydeck.billing.plan');

        if (! $this->confirm(sprintf('Create a %s plan "%s" at %s in Razorpay?', $plan['interval'], $plan['name'], Money::format($plan['amount'], $plan['currency'])), true)) {
            return self::FAILURE;
        }

        $remote = $razorpay->createPlan([
            'period' => $plan['interval'],
            'interval' => 1,
            'item' => [
                'name' => $plan['name'],
                'amount' => $plan['amount'],
                'currency' => $plan['currency'],
                'description' => 'RelayDeck workspace subscription',
            ],
        ]);

        $this->components->info('Plan created. Add this line to your .env:');
        $this->line("RAZORPAY_PLAN_ID={$remote['id']}");

        return self::SUCCESS;
    }
}
