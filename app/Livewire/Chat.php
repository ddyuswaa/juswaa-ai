<?php

namespace App\Livewire;

use App\Models\Conversation;
use App\Models\User;
use App\Services\ClaudeService;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Component;

class Chat extends Component
{
    public Conversation $conversation;

    public string $input = '';

    public ?string $error = null;

    public function send(ClaudeService $claude): void
    {
        $this->validate(['input' => 'required|string|max:5000']);
        $this->error = null;

        $text = $this->input;
        $dailyLimit = (int) config('services.ai.daily_limit', 20);
        $limiterKey = 'chat-daily:'.session()->getId().':'.now()->toDateString();

        if (RateLimiter::tooManyAttempts($limiterKey, $dailyLimit)) {
            $this->error = "You've reached today's message limit ({$dailyLimit} per day). Please come back tomorrow.";

            return;
        }

        $history = $this->conversation->messages()
            ->orderBy('id')
            ->get(['role', 'content'])
            ->toArray();
        $history[] = ['role' => 'user', 'content' => $text];

        RateLimiter::hit($limiterKey, max(1, (int) now()->endOfDay()->diffInSeconds(now())));

        try {
            $reply = $claude->chat($history, auth()->user());
        } catch (\Throwable $e) {
            report($e);
            $this->error = 'Sorry, your message could not be sent right now. Please try again shortly.';

            return;
        }

        $this->conversation->messages()->create([
            'role' => 'user',
            'content' => $text,
        ]);
        $this->conversation->messages()->create([
            'role' => 'assistant',
            'content' => $reply,
        ]);

        $this->input = '';

        if (in_array($this->conversation->title, [Conversation::DEFAULT_TITLE, 'New chat', ''], true)) {
            $this->conversation->update(['title' => str($text)->limit(40)]);
        }

        $this->dispatch('conversation-updated');
    }

    public function setTheme(string $theme): void
    {
        $validated = validator(['theme' => $theme], [
            'theme' => ['required', 'string', Rule::in(array_keys(User::THEMES))],
        ])->validate();

        if (auth()->check()) {
            auth()->user()->update(['theme' => $validated['theme']]);
        }
    }

    public function render()
    {
        return view('livewire.chat', [
            'messages' => $this->conversation->messages()->orderBy('id')->get(),
            'themes' => User::THEMES,
        ]);
    }
}
