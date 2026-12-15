<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('checklist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();

            $table->string('title');
            $table->text('description')->nullable();
            $table->boolean('is_required')->default(true);
            $table->unsignedInteger('position')->default(0);

            // pending | uploaded | approved | rejected (App\Enums\ChecklistItemStatus)
            $table->string('status', 20)->default('pending');
            $table->text('rejection_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();

            $table->timestamps();

            $table->index(['client_id', 'position']);
            $table->index(['client_id', 'is_required', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('checklist_items');
    }
};
