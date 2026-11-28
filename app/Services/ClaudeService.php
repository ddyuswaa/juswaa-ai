<?php

namespace App\Services;

use Illuminate\Support\Facade\Http;

class ClaudeService
{
    public function chat(array $messages): string
    {
        return Http::withHeaders([
            'x-api-key' => config('services.anthropic.key'),
            'anthropic-version' => '2023-06-01',
        ])
            ->timeout(60)
            ->post('https://api.anthropic.com/v1/messages', [
                'model' => config('services.anthropic.model'),
                'max_tokens' => 1024,
                'system' => 'You are a helpful personal assistant.',
                'messages' => $messages,
            ])
            ->throw()
            ->json('content.0.text');
    }
}


