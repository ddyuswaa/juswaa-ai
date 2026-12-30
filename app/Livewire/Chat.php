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
use Illuminate\Support\Str;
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

    public $voiceAttachment = null;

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
            $this->addError($name, 'The server returned an invalid upload response. Its PHP upload limit may be too low, or the upload service may be unavailable. Please retry.');

            return;
        }

        $messageText = strtolower(implode(' ', array_merge(...array_map(
            static fn (mixed $fieldMessages): array => (array) $fieldMessages,
            $messages
        ))));

        if (str_contains($messageText, 'kilobytes') || str_contains($messageText, 'too large') || str_contains($messageText, 'greater than')) {
            $this->addError($name, 'This file is too large. The maximum size is 5 MB.');

            return;
        }

        if (str_contains($messageText, 'type') || str_contains($messageText, 'extension')) {
            $this->addError($name, 'This file type is not supported. Choose a JPG, PNG, WEBP image, PDF, TXT, MD, CSV, or JSON file.');

            return;
        }

        if ($messages === []) {
            $this->addError($name, 'The server rejected this upload. Check the file size and format, then retry.');

            return;
        }

        foreach ($messages as $field => $fieldMessages) {
            $fieldName = $isMultiple ? str_replace('files', $name, $field) : str_replace('files.0', $name, $field);

            $this->addError($fieldName, 'The server rejected this upload. Check the file size and format, then retry.');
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
            'attachment' => ['nullable', 'file', 'max:5120', 'extensions:jpg,jpeg,png,webp,pdf,txt,md,csv,json', 'mimetypes:image/jpeg,image/png,image/webp,application/pdf,text/plain,text/markdown,text/csv,application/json'],
        ], [
            'attachment.max' => 'The file is too large. The limit is 5 MB.',
            'attachment.extensions' => 'Choose a JPG, PNG, WEBP image, PDF, TXT, MD, CSV, or JSON file.',
            'attachment.mimetypes' => 'This file type does not match its contents. Choose a real supported file.',
            'attachment.uploaded' => 'The file could not be uploaded. Check your connection and try again.',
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

        $mimeType = $attachment?->getMimeType();
        $isPdf = $mimeType === 'application/pdf';
        $isImage = is_string($mimeType) && str_starts_with($mimeType, 'image/');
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

        if ($attachment !== null && ! $isPdf && ! $isImage) {
            $attachmentText = mb_convert_encoding($attachment->get(), 'UTF-8', 'UTF-8');
            $attachmentText = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', str_replace(["\r\n", "\r"], "\n", $attachmentText)) ?? '');

            if ($attachmentText === '') {
                $this->addError('attachment', 'This file has no readable text. Try another file.');

                return;
            }

            if (mb_strlen($attachmentText) > PdfTextExtractor::MAX_TEXT_LENGTH) {
                $truncationNote = "\n\n[The rest of this file was cut because it is too long.]";
                $attachmentText = rtrim(mb_substr($attachmentText, 0, PdfTextExtractor::MAX_TEXT_LENGTH - mb_strlen($truncationNote))).$truncationNote;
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

        $defaultContent = $isImage ? 'What is in this image?' : 'What is in this file?';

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

    public function sendVoiceMessage(): bool
    {
        $this->ensureOwner();

        $validated = $this->validate([
            'voiceAttachment' => [
                'required',
                'file',
                'max:5120',
                'mimetypes:audio/webm,video/webm,audio/ogg,application/ogg,audio/mp4,video/mp4,audio/x-m4a,audio/mpeg,audio/aac,audio/wav,audio/x-wav,audio/wave',
            ],
        ], [
            'voiceAttachment.max' => 'This voice message is too large. The maximum size is 5 MB.',
            'voiceAttachment.mimetypes' => 'This audio format is not supported. Record the message again in a supported browser.',
            'voiceAttachment.uploaded' => 'The voice message could not be uploaded. Check your connection and try again.',
        ]);

        $voiceAttachment = $validated['voiceAttachment'];
        $extension = match ($voiceAttachment->getMimeType()) {
            'audio/webm', 'video/webm' => 'webm',
            'audio/ogg', 'application/ogg' => 'ogg',
            'audio/mp4', 'video/mp4', 'audio/x-m4a', 'audio/aac' => 'm4a',
            'audio/mpeg' => 'mp3',
            'audio/wav', 'audio/x-wav', 'audio/wave' => 'wav',
            default => 'audio',
        };
        $attachmentName = Str::uuid().'.'.$extension;
        $attachmentPath = $voiceAttachment->storeAs(
            'chat-audio/'.$this->conversation->id,
            $attachmentName,
            'local'
        );

        $this->conversation->messages()->create([
            'role' => 'user',
            'content' => 'Voice message',
            'image_path' => $attachmentPath,
            'attachment_name' => $attachmentName,
        ]);

        $this->voiceAttachment = null;
        $this->resetValidation('voiceAttachment');
        $this->dispatch('conversation-updated');
        $this->dispatch('scroll-bottom');

        return true;
    }

    public function sendVoiceTranscript(
        string $transcript,
        AiUsage $usage,
        PdfTextExtractor $pdfTextExtractor,
        MemoryManager $memoryManager
    ): bool {
        $previousMessageId = $this->conversation->messages()->max('id');
        $this->input = trim($transcript);
        $this->send($usage, $pdfTextExtractor, $memoryManager);

        $latestMessage = $this->conversation->messages()->latest('id')->first(['id', 'role']);

        return $latestMessage?->role === 'user' && (int) $latestMessage->id !== (int) $previousMessageId;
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
