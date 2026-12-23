<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conversations', function (Blueprint $table): void {
            // owner_id replaces the old per-session guest ownership.
            $table->foreignId('owner_id')
                ->nullable()
                ->after('id')
                ->constrained('users')
                ->cascadeOnDelete();
        });

        Schema::table('users', function (Blueprint $table): void {
            // Per-user daily AI message counter, reset when the date changes.
            $table->unsignedInteger('daily_messages_used')->default(0);
            $table->date('daily_messages_date')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('conversations', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('owner_id');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['daily_messages_used', 'daily_messages_date']);
        });
    }
};
