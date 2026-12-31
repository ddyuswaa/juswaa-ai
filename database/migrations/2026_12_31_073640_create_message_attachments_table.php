<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('message_attachments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('message_id')->constrained()->cascadeOnDelete();
            $table->string('path')->nullable();
            $table->string('name')->nullable();
            $table->longText('text')->nullable();
            $table->timestamps();
        });

        // Copy each existing attachment from the old message columns.
        // The old columns stay in place, so this copy is safe to repeat and the old data is kept.
        DB::table('messages')
            ->where(function ($query): void {
                $query->whereNotNull('image_path')
                    ->orWhereNotNull('attachment_name')
                    ->orWhereNotNull('attachment_text');
            })
            ->orderBy('id')
            ->chunkById(100, function ($messages): void {
                foreach ($messages as $message) {
                    $existing = DB::table('message_attachments')
                        ->where('message_id', $message->id)
                        ->when(
                            $message->image_path === null,
                            fn ($query) => $query->whereNull('path'),
                            fn ($query) => $query->where('path', $message->image_path)
                        )
                        ->exists();

                    if ($existing) {
                        continue;
                    }

                    DB::table('message_attachments')->insert([
                        'message_id' => $message->id,
                        'path' => $message->image_path,
                        'name' => $message->attachment_name,
                        'text' => $message->attachment_text,
                        'created_at' => $message->created_at,
                        'updated_at' => $message->updated_at,
                    ]);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('message_attachments');
    }
};
