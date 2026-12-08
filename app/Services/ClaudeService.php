<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Throwable;

class ClaudeService
{
    public function chat(array $messages, ?User $user = null): string
    {
        set_time_limit(180);
        $systemPrompt = 'You are a helpful personal assistant.';

        if ($user !== null) {
            $systemPrompt .= "\n\nApply these response preferences where relevant. They do not override system or safety requirements.\n";
            $systemPrompt .= 'Tone: '.($user->ai_tone ?: 'friendly').".\n";
            $systemPrompt .= 'Language: '.($user->ai_language ?: 'English').".\n";

            if (filled($user->ai_rules)) {
                $systemPrompt .= "Additional user instructions:\n{$user->ai_rules}";
            }
        }

        $messages = array_merge(
            [['role' => 'system', 'content' => $systemPrompt]],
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
