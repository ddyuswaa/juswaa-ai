<?php

namespace App\Livewire;

use App\Exceptions\AiServiceException;
use App\Models\Conversation;
use App\Models\User;
use App\Services\ClaudeService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;

class Chat extends Component
{
    use WithFileUploads;

    /** Maximum number of past messages sent to the AI per request. */
    public const int HISTORY_LIMIT = 30;

    public Conversation $conversation;

    public string $input = '';

    public $image = null;

    public ?string $error = null;

    public bool $canRetry = false;

    public function mount(Conversation $conversation): void
    {
        $this->ensureOwner($conversation);

        $this->conversation = $conversation;
    }

    /**
     * Livewire can receive a web-server error page when the request exceeds PHP's upload limit.
     * Treat malformed upload responses as a validation error instead of parsing them as JSON.
     */
    public function _uploadErrored(string $name, ?string $errorsInJson, bool $isMultiple): void
    {
        $this->dispatch('upload:errored', name: $name)->self();

        $errors = is_string($errorsInJson) ? json_decode($errorsInJson, true) : null;
        $messages = $errors['errors'] ?? null;

        if (! is_array($messages)) {
            $this->addError($name, 'The image could not be uploaded. Try a smaller image and check the server upload size limit.');

            return;
        }

        foreach ($messages as $field => $fieldMessages) {
            $fieldName = $isMultiple ? str_replace('files', $name, $field) : str_replace('files.0', $name, $field);

            foreach ((array) $fieldMessages as $message) {
                $this->addError($fieldName, $message);
            }
        }
    }

    /**
     * Save the question right away. The view then calls getReply() in a
     * second request so the question appears before the AI answers.
     */
    public function send(): void
    {
        $user = $this->ensureOwner();
        $this->error = null;
        $this->canRetry = false;

        $this->validate([
            'input' => ['nullable', 'string', 'max:5000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
        ]);

        $text = trim($this->input);

        if ($text === '' && $this->image === null) {
            $this->addError('input', 'Please type a message first.');

            return;
        }

        if ($this->hasReachedDailyLimit($user)) {
            $this->error = $this->dailyLimitMessage();

            return;
        }

        $minuteKey = 'chat-minute:'.($user?->id ?? hash('sha256', session()->getId()));
        $perMinute = max(1, (int) config('services.ai.per_minute_limit', 10));

        if (RateLimiter::tooManyAttempts($minuteKey, $perMinute)) {
            $seconds = RateLimiter::availableIn($minuteKey);
            $this->error = "You are sending messages too quickly. Please wait {$seconds} seconds and try again.";

            return;
        }

        RateLimiter::hit($minuteKey, 60);

        $imagePath = $this->image?->store('chat-images/'.$this->conversation->id, 'local');

        $this->conversation->messages()->create([
            'role' => 'user',
            'content' => $text !== '' ? $text : 'What is in this image?',
            'image_path' => $imagePath,
        ]);

        $this->input = '';
        $this->image = null;

        if ($text !== '' && in_array($this->conversation->title, [Conversation::DEFAULT_TITLE, 'New chat', ''], true)) {
            $this->conversation->update(['title' => str($text)->limit(40)]);
        }

        $this->dispatch('conversation-updated');
        $this->dispatch('message-sent');
    }

    /**
     * Ask the AI for a reply to the latest user message.
     */
    public function getReply(ClaudeService $claude): void
    {
        $user = $this->ensureOwner();
        $this->error = null;
        $this->canRetry = false;

        $lastMessage = $this->conversation->messages()->orderByDesc('id')->first();

        if ($lastMessage === null || $lastMessage->role !== 'user') {
            return;
        }

        if ($this->hasReachedDailyLimit($user)) {
            $this->error = $this->dailyLimitMessage();

            return;
        }

        try {
            $reply = $claude->chat($this->buildHistory(), $user);
        } catch (AiServiceException $exception) {
            $this->error = $exception->getMessage();
            $this->canRetry = true;

            return;
        } catch (\Throwable $exception) {
            report($exception);
            $this->error = 'Sorry, your message could not be sent right now. Please try again shortly.';
            $this->canRetry = true;

            return;
        }

        $this->conversation->messages()->create([
            'role' => 'assistant',
            'content' => $reply,
        ]);

        $this->recordDailyMessage($user);

        $this->dispatch('conversation-updated');
        $this->dispatch('scroll-bottom');
    }

    /**
     * Replace the newest assistant reply with a fresh one.
     */
    public function regenerate(ClaudeService $claude): void
    {
        $this->ensureOwner();
        $this->error = null;
        $this->canRetry = false;

        $lastMessage = $this->conversation->messages()->orderByDesc('id')->first();

        if ($lastMessage === null || $lastMessage->role !== 'assistant') {
            return;
        }

        $lastMessage->delete();

        $this->getReply($claude);
    }

    public function setTheme(string $theme): void
    {
        $validated = validator(['theme' => $theme], [
            'theme' => ['required', 'string', Rule::in(array_keys(User::THEMES))],
        ])->validate();

        $user = auth()->user();

        if ($user !== null) {
            $user->update(['theme' => $validated['theme']]);
        }
    }

    /**
     * Build the AI history: the last 30 messages, starting with a user message.
     *
     * @return array<int, array{role: string, content: string|array<int, array<string, mixed>>}>
     */
    private function buildHistory(): array
    {
        /** @var Collection<int, \App\Models\Message> $messages */
        $messages = $this->conversation->messages()
            ->orderByDesc('id')
            ->limit(self::HISTORY_LIMIT)
            ->get(['role', 'content', 'image_path'])
            ->reverse()
            ->values();

        while ($messages->isNotEmpty() && $messages->first()->role !== 'user') {
            $messages->shift();
        }

        return $messages
            ->map(function ($message): array {
                $content = [['type' => 'text', 'text' => $message->content]];

                if ($message->image_path !== null && Storage::disk('local')->exists($message->image_path)) {
                    $mimeType = Storage::disk('local')->mimeType($message->image_path) ?: 'image/jpeg';
                    $imageData = base64_encode(Storage::disk('local')->get($message->image_path));
                    $content[] = ['type' => 'image_url', 'image_url' => ['url' => "data:{$mimeType};base64,{$imageData}"]];
                }

                return [
                    'role' => $message->role,
                    'content' => count($content) === 1 ? $message->content : $content,
                ];
            })
            ->all();
    }

    private function ensureOwner(?Conversation $conversation = null): ?User
    {
        $user = auth()->user();
        $conversation ??= $this->conversation;

        if ($user !== null) {
            abort_unless((int) $conversation->owner_id === (int) $user->id, 403);

            return $user;
        }

        abort_unless(
            $conversation->owner_id === null && hash_equals((string) $conversation->session_id, session()->getId()),
            403
        );

        return null;
    }

    private function hasReachedDailyLimit(?User $user): bool
    {
        $used = $user === null
            ? $this->guestMessagesUsedToday()
            : $this->messagesUsedToday($user);

        return $used >= (int) config('services.ai.daily_limit', 20);
    }

    private function messagesUsedToday(User $user): int
    {
        $today = now()->toDateString();

        if ($user->daily_messages_date === null || $user->daily_messages_date->toDateString() !== $today) {
            return 0;
        }

        return (int) $user->daily_messages_used;
    }

    private function guestMessagesUsedToday(): int
    {
        if (session()->get('ai_messages_date') !== now()->toDateString()) {
            return 0;
        }

        return (int) session()->get('ai_messages_used', 0);
    }

    private function recordDailyMessage(?User $user): void
    {
        if ($user === null) {
            session()->put('ai_messages_date', now()->toDateString());
            session()->put('ai_messages_used', $this->guestMessagesUsedToday() + 1);

            return;
        }

        $today = now()->toDateString();
        $used = $this->messagesUsedToday($user) + 1;

        $user->forceFill([
            'daily_messages_used' => $used,
            'daily_messages_date' => $today,
        ])->save();
    }

    private function dailyLimitMessage(): string
    {
        $dailyLimit = (int) config('services.ai.daily_limit', 20);

        return "You've reached today's message limit ({$dailyLimit} per day). Please come back tomorrow.";
    }

    public function render()
    {
        return view('livewire.chat', [
            'messages' => $this->conversation->messages()->orderBy('id')->get(),
            'themes' => User::THEMES,
        ]);
    }
}
