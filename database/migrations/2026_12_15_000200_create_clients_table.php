<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            $table->string('name');
            $table->string('company_name')->nullable();
            $table->string('email');
            $table->string('phone', 50)->nullable();
            $table->text('notes')->nullable();

            // Kanban state. Values are enforced by App\Enums\ClientStage.
            $table->string('stage', 32)->default('invited');
            $table->unsignedInteger('position')->default(0);
            $table->timestamp('stage_changed_at')->useCurrent();

            // Magic-link portal. Lookups use the SHA-256 hash only.
            $table->char('portal_token_hash', 64)->unique();
            $table->text('portal_token');
            $table->timestamp('portal_token_expires_at')->nullable();
            $table->timestamp('portal_last_viewed_at')->nullable();

            $table->timestamp('last_reminder_sent_at')->nullable();
            $table->timestamps();

            $table->index(['workspace_id', 'stage', 'position']);
            $table->index(['stage', 'stage_changed_at']);
            $table->index(['workspace_id', 'email']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};
