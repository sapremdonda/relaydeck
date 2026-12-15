<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workspaces', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            // Nullable so the owner can be attached after both rows exist;
            // nulled rather than cascaded so deleting a user never wipes a workspace.
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('workspace_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            $table->string('role', 20)->default('member')->after('workspace_id');
            $table->index(['workspace_id', 'role']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['workspace_id', 'role']);
            $table->dropConstrainedForeignId('workspace_id');
            $table->dropColumn('role');
        });

        Schema::dropIfExists('workspaces');
    }
};
