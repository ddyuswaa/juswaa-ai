<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class ClaudeService
{
    public function chat(array $messages): string
    {
        $messages = array_merge(
            [['role' => 'system', 'content' => 'You are a helpful personal assistant.']],
            $messages
        );

        $response = Http::withToken((string) config('services.ai.key') ?: 'none')
            ->timeout(60)
            ->post(rtrim(config('services.ai.url'), '/') . '/chat/completions', [
                'model' => config('services.ai.model'),
                'messages' => $messages,
            ]);

        if ($response->failed()) {
            throw new \RuntimeException(
                'API error ' . $response->status() . ': ' . $response->body()
            );
        }

        return $response->json('choices.0.message.content');
    }
}