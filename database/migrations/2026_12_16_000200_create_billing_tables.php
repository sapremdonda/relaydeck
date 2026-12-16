<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workspaces', function (Blueprint $table) {
            $table->timestamp('trial_ends_at')->nullable()->after('owner_id');
        });

        // Existing workspaces get a fresh trial rather than being locked out.
        DB::table('workspaces')->update(['trial_ends_at' => now()->addDays(config('relaydeck.billing.trial_days'))]);

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('razorpay_subscription_id')->unique();
            $table->string('razorpay_plan_id');
            // Mirrors Razorpay: created, authenticated, active, pending, halted, cancelled, completed, expired
            $table->string('status', 20)->default('created');
            $table->timestamp('current_period_start')->nullable();
            $table->timestamp('current_period_end')->nullable();
            $table->timestamp('charge_at')->nullable();
            $table->boolean('cancel_at_period_end')->default(false);
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();

            $table->index(['workspace_id', 'status']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscription_id')->nullable()->constrained()->nullOnDelete();
            $table->string('razorpay_payment_id')->unique();
            $table->string('razorpay_invoice_id')->nullable();
            $table->unsignedBigInteger('amount'); // paise
            $table->char('currency', 3);
            $table->string('status', 20); // captured, failed, refunded
            $table->string('method', 30)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['workspace_id', 'created_at']);
        });

        // Razorpay retries webhooks; remember which events were handled.
        Schema::create('webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 20);
            $table->string('event_id')->unique();
            $table->string('type', 60);
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_events');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('subscriptions');

        Schema::table('workspaces', function (Blueprint $table) {
            $table->dropColumn('trial_ends_at');
        });
    }
};
