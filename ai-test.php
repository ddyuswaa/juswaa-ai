<?php


/**
 * Configures the ai test build behavior.
 */

namespace App\Services;

use Illuminate\Support\Facades\Http;

class ClaudeService
{
    public function chat(array $messages): string
    {
        set_time_limit(180);

        $messages = array_merge(
            [['role' => 'system', 'content' => 'You are a helpful personal assistant. Answer in English. Keep answers short and clear unless asked for detail.']],
            $messages
        );

        $response = Http::withToken((string) config('services.ai.key') ?: 'none')
            ->connectTimeout(15)
            ->timeout(47)
            ->retry(2, 1000, throw: false)
            ->post(rtrim(config('services.ai.url'), '/') . '/chat/completions', [
                'model' => config('services.ai.model'),
                'messages' => $messages,
                'max_tokens' => 2000,
                'reasoning_effort' => 'low',
            ]);

        if ($response->failed()) {
            throw new \RuntimeException(
                'API error ' . $response->status() . ': ' . $response->body()
            );
        }

        return $response->json('choices.0.message.content');
    }
}