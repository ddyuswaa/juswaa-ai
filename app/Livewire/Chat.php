<?php

namespace App\Livewire;

use App\Exceptions\AiServiceException;
use App\Models\Conversation;
use App\Models\User;
use App\Services\AiUsage;
use App\Services\ChatHistory;
use App\Services\ClaudeService;
use App\Services\MemoryManager;
use App\Services\PdfTextExtractor;
use Illuminate\Support\Facades\RateLimiter;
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

    public $attachment = null;

    public ?string $error = null;

    public ?string $memoryNotice = null;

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
            $this->addError($name, 'The file could not be uploaded. Try a smaller file (5 MB max) and check the server upload size limit.');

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
    public function send(AiUsage $usage, PdfTextExtractor $pdfTextExtractor, MemoryManager $memoryManager): void
    {
        $user = $this->ensureOwner();
        $this->error = null;
        $this->memoryNotice = null;
        $this->canRetry = false;

        $this->validate([
            'input' => ['nullable', 'string', 'max:5000'],
            'attachment' => ['nullable', 'file', 'max:5120', 'extensions:jpg,jpeg,png,webp,pdf', 'mimetypes:image/jpeg,image/png,image/webp,application/pdf'],
        ], [
            'attachment.max' => 'The file is too large. The limit is 5 MB.',
            'attachment.extensions' => 'Only JPG, PNG, WEBP, and PDF files are allowed.',
            'attachment.mimetypes' => 'This file is not a real JPG, PNG, WEBP, or PDF. Choose a real file.',
            'attachment.uploaded' => 'The file could not be uploaded. Try a smaller file.',
        ]);

        $text = trim($this->input);
        $attachment = $this->attachment;

        if ($text === '' && $attachment === null) {
            $this->addError('input', 'Please type a message first.');

            return;
        }

        if ($usage->hasReachedDailyLimit($user)) {
            $this->error = $usage->dailyLimitMessage();

            return;
        }

        $isPdf = $attachment !== null && $attachment->getMimeType() === 'application/pdf';
        $attachmentText = null;

        if ($isPdf) {
            try {
                $attachmentText = $pdfTextExtractor->extract((string) $attachment->getRealPath());
            } catch (\Throwable $exception) {
                report($exception);
                $this->addError('attachment', 'This PDF could not be read. Try another PDF file.');

                return;
            }

            if ($attachmentText === '') {
                $this->addError('attachment', 'No readable text was found in this PDF. Scanned PDFs are not supported yet. Try a text-based PDF or upload a screenshot as an image.');

                return;
            }
        }

        $minuteKey = 'chat-minute:'.($user?->id ?? hash('sha256', session()->getId()));
        $perMinute = max(1, (int) config('services.ai.per_minute_limit', 10));

        if (RateLimiter::tooManyAttempts($minuteKey, $perMinute)) {
            $seconds = RateLimiter::availableIn($minuteKey);
            $this->error = "You are sending messages too quickly. Please wait {$seconds} seconds and try again.";

            return;
        }

        RateLimiter::hit($minuteKey, 60);

        $attachmentPath = $attachment?->store('chat-images/'.$this->conversation->id, 'local');
        $attachmentName = $attachment !== null
            ? mb_substr(basename($attachment->getClientOriginalName()), 0, 255)
            : null;

        $defaultContent = $isPdf ? 'What is in this document?' : 'What is in this image?';

        $previousMessage = $this->conversation->messages()->orderByDesc('id')->first();
        $lastAssistant = $previousMessage?->role === 'assistant' ? $previousMessage : null;

        $this->conversation->messages()->create([
            'role' => 'user',
            'content' => $text !== '' ? $text : $defaultContent,
            'image_path' => $attachmentPath,
            'attachment_name' => $attachmentName,
            'attachment_text' => $attachmentText,
        ]);

        if ($user !== null && $text !== '') {
            $this->memoryNotice = $memoryManager->rememberFromMessage(
                $user,
                $text,
                $lastAssistant?->content ?? ''
            );
        }

        $this->input = '';
        $this->attachment = null;

        if ($text !== '' && in_array($this->conversation->title, [Conversation::DEFAULT_TITLE, 'New chat', ''], true)) {
            $this->conversation->update(['title' => str($text)->limit(40)]);
        }

        $this->dispatch('conversation-updated');
        $this->dispatch('message-sent');
    }

    /**
     * Ask the AI for a reply to the latest user message.
     */
    public function getReply(ClaudeService $claude, AiUsage $usage, ChatHistory $history): void
    {
        $user = $this->ensureOwner();
        $this->error = null;
        $this->canRetry = false;

        $lastMessage = $this->conversation->messages()->orderByDesc('id')->first();

        if ($lastMessage === null || $lastMessage->role !== 'user') {
            return;
        }

        if ($usage->hasReachedDailyLimit($user)) {
            $this->error = $usage->dailyLimitMessage();

            return;
        }

        try {
            $reply = $claude->chat($history->build($this->conversation, self::HISTORY_LIMIT), $user);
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

        $usage->recordMessage($user);

        $this->dispatch('conversation-updated');
        $this->dispatch('scroll-bottom');
    }

    /**
     * Replace the newest assistant reply with a fresh one.
     */
    public function regenerate(ClaudeService $claude, AiUsage $usage, ChatHistory $history): void
    {
        $this->ensureOwner();
        $this->error = null;
        $this->canRetry = false;

        $lastMessage = $this->conversation->messages()->orderByDesc('id')->first();

        if ($lastMessage === null || $lastMessage->role !== 'assistant') {
            return;
        }

        $lastMessage->delete();

        $this->getReply($claude, $usage, $history);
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

    public function render()
    {
        return view('livewire.chat', [
            'messages' => $this->conversation->messages()->orderBy('id')->get(),
            'themes' => User::THEMES,
        ]);
    }
}
