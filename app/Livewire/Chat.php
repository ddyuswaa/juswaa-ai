<?php

namespace App\Livewire;

use App\Models\Conversation;
use App\Services\ClaudeService;
use Livewire\Component;

class Chat extends Component
{
    public Conversation $conversation;

    public string $input = '';

    public ?string $error = null;

    public function send(ClaudeService $claude)
    {
        $this->validate(['input' => 'required|string|max:5000']);
        $this->error = null;

        $text = $this->input;
        $this->input = '';

        $this->conversation->messages()->create([
            'role' => 'user',
            'content' => $text,
        ]);

        if (in_array($this->conversation->title, [Conversation::DEFAULT_TITLE, 'New chat', ''], true)) {
            $this->conversation->update(['title' => str($text)->limit(40)]);
        }

        $history = $this->conversation->messages()
            ->orderBy('id')
            ->get(['role', 'content'])
            ->toArray();

        try {
            $reply = $claude->chat($history);
        } catch (\Throwable $e) {
            report($e);
            $this->error = 'The AI could not reply right now. Please try again in a moment.';

            return;
        }

        $this->conversation->messages()->create([
            'role' => 'assistant',
            'content' => $reply,
        ]);

        $this->dispatch('conversation-updated');
    }

    public function render()
    {
        return view('livewire.chat', [
            'messages' => $this->conversation->messages()->orderBy('id')->get(),
        ]);
    }
}
