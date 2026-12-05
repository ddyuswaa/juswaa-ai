<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Throwable;

class ClaudeService
{
    public function chat(array $messages): string
    {
        set_time_limit(180);
        $messages = array_merge(
            [['role' => 'system', 'content' => 'You are a helpful personal assistant.']],
            $messages
        );

        $response = Http::withToken((string) config('services.ai.key') ?: 'none')
            ->timeout(35)
            ->connectTimeout(10)
            ->retry([250, 1000], function (Throwable $exception, PendingRequest $request): bool {
                if ($exception instanceof ConnectionException) {
                    return true;
                }

                return $exception instanceof \Illuminate\Http\Client\RequestException
                    && ($exception->response->status() === 429 || $exception->response->serverError());
            })
            ->post(rtrim(config('services.ai.url'), '/') . '/chat/completions', [
                'model' => config('services.ai.model'),
                'messages' => $messages,
                'max_tokens' => 800
            ]);

        if ($response->failed()) {
            throw new \RuntimeException('The AI service is temporarily unavailable. Please try again.');
        }

        $reply = $response->json('choices.0.message.content');

        if (! is_string($reply) || trim($reply) === '') {
            throw new \RuntimeException('The AI service returned an empty response. Please try again.');
        }

        return $reply;
    }
}
