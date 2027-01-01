<?php


/**
 * Manages the chat Livewire component.
 */

namespace App\Livewire;

use App\Exceptions\AiServiceException;
use App\Models\Conversation;
use App\Models\User;
use App\Services\AiUsage;
use App\Services\ChatHistory;
use App\Services\ClaudeService;
use App\Services\MemoryManager;
use App\Services\PdfTextExtractor;
use App\Services\ProjectContext;
use Illuminate\Http\UploadedFile;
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

    /** @var array<int, mixed> Up to 5 files waiting to be sent. */
    public array $attachments = [];

    public $voiceAttachment = null;

    public ?string $error = null;

    public ?string $memoryNotice = null;

    public bool $canRetry = false;

    public ?int $editingMessageId = null;

    public string $editingContent = '';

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
        $this->resetErrorBag($name);

        $errors = is_string($errorsInJson) ? json_decode($errorsInJson, true) : null;
        $messages = $errors['errors'] ?? null;

        if (! is_array($messages)) {
            $this->addError($name, $name === 'voiceAttachment'
                ? 'The upload failed before validation (network, expired upload link, rate limit, or server upload limit). Your recording is still available; retry the upload.'
                : 'The upload failed. Check your connection and try again.');

            return;
        }

        logger()->warning('Livewire temporary upload rejected with HTTP 422.', [
            'field' => $name,
            'response_body' => $errorsInJson,
        ]);

        $flatMessages = [];

        foreach ($messages as $field => $fieldMessages) {
            foreach ((array) $fieldMessages as $fieldMessage) {
                if (is_string($fieldMessage) && $fieldMessage !== '') {
                    $flatMessages[] = $fieldMessage;
                }
            }
        }

        $messageText = strtolower(implode(' ', $flatMessages));

        if (str_contains($messageText, 'failed to upload')) {
            if ($name !== 'voiceAttachment') {
                $this->addError($name, 'The file is too large for the server. The maximum size is 5 MB.');

                return;
            }

            $phpLimit = ini_get('upload_max_filesize') ?: '2M';
            $this->addError($name, "The server rejected {$name} before validation (HTTP 422; PHP upload_max_filesize is {$phpLimit}). Your recording is still available; retry with a smaller file.");

            return;
        }

        if (str_contains($messageText, 'kilobytes') || str_contains($messageText, 'too large') || str_contains($messageText, 'greater than')) {
            if ($name !== 'voiceAttachment') {
                $this->addError($name, 'The server rejected the file (HTTP 422). This file is too large. The maximum size is 5 MB.');

                return;
            }

            $label = 'voice message';
            $this->addError($name, "The server rejected {$name} (HTTP 422): this {$label} is too large. The maximum size is 5 MB. Your recording is still available; retry with a smaller file.");

            return;
        }

        if (str_contains($messageText, 'type') || str_contains($messageText, 'extension') || str_contains($messageText, 'mime')) {
            $this->addError(
                $name,
                $name === 'voiceAttachment'
                    ? 'The server rejected voiceAttachment (HTTP 422): this audio format is not supported. Your recording is still available; retry after changing browsers.'
                    : 'The server rejected the file (HTTP 422). This file type is not supported. Choose a JPG, PNG, WEBP image, PDF, TXT, MD, CSV, or JSON file.'
            );

            return;
        }

        if ($flatMessages === []) {
            $this->addError($name, $name === 'voiceAttachment'
                ? "The server rejected the {$name} upload (HTTP 422) without a validation message. Your recording is still available; retry the upload."
                : 'The upload failed. Check your connection and try again.');

            return;
        }

        if ($name !== 'voiceAttachment') {
            $cleaned = str_replace(['files.0', 'files'], 'file', (string) ((array) reset($messages))[0]);
            $this->addError($name, "The server rejected the file (HTTP 422): {$cleaned}");

            return;
        }

        foreach ($messages as $field => $fieldMessages) {
            $fieldName = $isMultiple ? str_replace('files', $name, $field) : str_replace('files.0', $name, $field);
            $cleaned = str_replace(['files.0', 'files'], 'voice message', (string) ((array) $fieldMessages)[0]);
            $this->addError($fieldName, "The server rejected {$fieldName} (HTTP 422): {$cleaned}");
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
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => [
                'required',
                'file',
                'max:5120',
                'extensions:jpg,jpeg,png,webp,pdf,txt,md,csv,json',
                'mimetypes:image/jpeg,image/png,image/webp,application/pdf,text/plain,text/markdown,text/x-markdown,text/csv,application/csv,application/json',
                static function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! $value instanceof UploadedFile) {
                        return;
                    }

                    $allowedMimeTypes = [
                        'jpg' => ['image/jpeg'],
                        'jpeg' => ['image/jpeg'],
                        'png' => ['image/png'],
                        'webp' => ['image/webp'],
                        'pdf' => ['application/pdf'],
                        'txt' => ['text/plain'],
                        'md' => ['text/plain', 'text/markdown', 'text/x-markdown'],
                        'csv' => ['text/plain', 'text/csv', 'application/csv'],
                        'json' => ['text/plain', 'application/json'],
                    ];

                    $extension = strtolower($value->getClientOriginalExtension());
                    $mimeType = (string) $value->getMimeType();

                    if (! in_array($mimeType, $allowedMimeTypes[$extension] ?? [], true)) {
                        $fail('This file type does not match its contents. Choose a real supported file.');
                    }
                },
            ],
        ], [
            'attachments.max' => 'You can attach up to 5 files to one message.',
            'attachments.*.required' => 'One of the files is missing. Attach it again.',
            'attachments.*.max' => 'Each file must be 5 MB or smaller.',
            'attachments.*.extensions' => 'Choose a JPG, PNG, WEBP image, PDF, TXT, MD, CSV, or JSON file.',
            'attachments.*.mimetypes' => 'This file type does not match its contents. Choose a real supported file.',
            'attachments.*.uploaded' => 'A file could not be uploaded. Check your connection and try again.',
            'attachments.*.file' => 'A file could not be uploaded. Check your connection and try again.',
        ]);

        $text = trim($this->input);
        $attachments = array_values(array_filter($this->attachments, fn (mixed $file): bool => $file !== null));

        if ($text === '' && $attachments === []) {
            $this->addError('input', 'Please type a message first.');

            return;
        }

        if ($usage->hasReachedDailyLimit($user)) {
            $this->error = $usage->dailyLimitMessage();

            return;
        }

        $prepared = [];

        foreach ($attachments as $file) {
            $mimeType = $file->getMimeType();
            $isPdf = $mimeType === 'application/pdf';
            $isImage = is_string($mimeType) && str_starts_with($mimeType, 'image/');
            $attachmentText = null;
            $originalName = mb_substr(basename($file->getClientOriginalName()), 0, 255);

            if ($isPdf) {
                try {
                    $attachmentText = $pdfTextExtractor->extract((string) $file->getRealPath());
                } catch (\Throwable $exception) {
                    report($exception);
                    $this->addError('attachments', "{$originalName} could not be read. Try another PDF file.");

                    return;
                }

                if ($attachmentText === '') {
                    $this->addError('attachments', "No readable text was found in {$originalName}. Scanned PDFs are not supported yet. Try a text-based PDF or upload a screenshot as an image.");

                    return;
                }
            }

            if (! $isPdf && ! $isImage) {
                $attachmentText = mb_convert_encoding($file->get(), 'UTF-8', 'UTF-8');
                $attachmentText = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', str_replace(["\r\n", "\r"], "\n", $attachmentText)) ?? '');

                if ($attachmentText === '') {
                    $this->addError('attachments', "{$originalName} has no readable text. Try another file.");

                    return;
                }

                if (mb_strlen($attachmentText) > PdfTextExtractor::MAX_TEXT_LENGTH) {
                    $truncationNote = "\n\n[The rest of this file was cut because it is too long.]";
                    $attachmentText = rtrim(mb_substr($attachmentText, 0, PdfTextExtractor::MAX_TEXT_LENGTH - mb_strlen($truncationNote))).$truncationNote;
                }
            }

            $prepared[] = [
                'file' => $file,
                'name' => $originalName,
                'text' => $attachmentText,
                'is_image' => $isImage,
            ];
        }

        $minuteKey = 'chat-minute:'.($user?->id ?? hash('sha256', session()->getId()));
        $perMinute = max(1, (int) config('services.ai.per_minute_limit', 10));

        if (RateLimiter::tooManyAttempts($minuteKey, $perMinute)) {
            $seconds = RateLimiter::availableIn($minuteKey);
            $this->error = "You are sending messages too quickly. Please wait {$seconds} seconds and try again.";

            return;
        }

        RateLimiter::hit($minuteKey, 60);

        $defaultContent = match (true) {
            count($prepared) > 1 => 'What is in these attachments?',
            $prepared !== [] && $prepared[0]['is_image'] => 'What is in this image?',
            default => 'What is in this file?',
        };

        $previousMessage = $this->conversation->messages()->orderByDesc('id')->first();
        $lastAssistant = $previousMessage?->role === 'assistant' ? $previousMessage : null;

        $message = $this->conversation->messages()->create([
            'role' => 'user',
            'content' => $text !== '' ? $text : $defaultContent,
        ]);

        foreach ($prepared as $index => $item) {
            $path = $item['file']->store('chat-images/'.$this->conversation->id, 'local');

            $message->attachments()->create([
                'path' => $path,
                'name' => $item['name'],
                'text' => $item['text'],
            ]);

            // Keep the first file in the old message columns for older code and links.
            if ($index === 0) {
                $message->update([
                    'image_path' => $path,
                    'attachment_name' => $item['name'],
                    'attachment_text' => $item['text'],
                ]);
            }
        }

        if ($user !== null && $text !== '') {
            $this->memoryNotice = $memoryManager->rememberFromMessage(
                $user,
                $text,
                $lastAssistant?->content ?? ''
            );
        }

        $this->input = '';
        $this->attachments = [];
        $this->resetValidation();

        if ($text !== '' && in_array($this->conversation->title, [Conversation::DEFAULT_TITLE, 'New chat', ''], true)) {
            $this->conversation->update(['title' => str($text)->limit(40)]);
        }

        $this->dispatch('conversation-updated');
        $this->dispatch('message-sent');
    }

    /**
     * Remove one selected attachment and clear the attachment errors.
     */
    public function removeAttachment(int $index): void
    {
        $attachments = array_values($this->attachments);
        unset($attachments[$index]);

        $this->attachments = array_values($attachments);
        $this->resetValidation();
        $this->resetErrorBag();
    }

    public function sendVoiceMessage(): bool
    {
        $this->ensureOwner();

        $validated = $this->validate([
            'voiceAttachment' => [
                'required',
                'file',
                static function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($value instanceof UploadedFile && $value->getSize() === 0) {
                        $fail('The voice recording is empty. Record again before sending.');
                    }
                },
                'max:5120',
                'mimetypes:audio/webm,video/webm,video/x-matroska,audio/x-matroska,audio/ogg,application/ogg,audio/opus,audio/mp4,video/mp4,audio/x-m4a,audio/mp4a-latm,audio/mpeg,audio/aac,audio/wav,audio/x-wav,audio/wave',
            ],
        ], [
            'voiceAttachment.max' => 'This voice message is too large. The maximum size is 5 MB.',
            'voiceAttachment.mimetypes' => 'This audio format is not supported. Record the message again in a supported browser.',
            'voiceAttachment.uploaded' => 'The voice message upload failed before validation. Your recording is still available; retry the upload.',
        ]);

        $voiceAttachment = $validated['voiceAttachment'];
        $extension = match ($voiceAttachment->getMimeType()) {
            'audio/webm', 'video/webm', 'video/x-matroska', 'audio/x-matroska' => 'webm',
            'audio/ogg', 'application/ogg', 'audio/opus' => 'ogg',
            'audio/mp4', 'video/mp4', 'audio/x-m4a', 'audio/mp4a-latm', 'audio/aac' => 'm4a',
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
    public function getReply(ClaudeService $claude, AiUsage $usage, ChatHistory $history, ProjectContext $projectContext): void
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
            $reply = $claude->chat(
                $history->build($this->conversation, self::HISTORY_LIMIT),
                $user,
                $projectContext->forConversation($this->conversation)
            );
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
    public function regenerate(ClaudeService $claude, AiUsage $usage, ChatHistory $history, ProjectContext $projectContext): void
    {
        $this->ensureOwner();
        $this->error = null;
        $this->canRetry = false;

        $lastMessage = $this->conversation->messages()->orderByDesc('id')->first();

        if ($lastMessage === null || $lastMessage->role !== 'assistant') {
            return;
        }

        $lastMessage->delete();

        $this->getReply($claude, $usage, $history, $projectContext);
    }

    /**
     * Start editing one of this chat's user messages.
     */
    public function startEdit(int $messageId): void
    {
        $this->ensureOwner();
        $this->resetValidation('editingContent');

        $message = $this->conversation->messages()->whereKey($messageId)->first();

        if ($message === null || $message->role !== 'user') {
            return;
        }

        $this->editingMessageId = $message->id;
        $this->editingContent = $message->content;
    }

    /**
     * Close the edit box and clear its draft text.
     */
    public function cancelEdit(): void
    {
        $this->resetValidation('editingContent');
        $this->editingMessageId = null;
        $this->editingContent = '';
    }

    /**
     * Save an edited user message, remove all later messages, and ask for a new reply.
     */
    public function saveEdit(AiUsage $usage): void
    {
        $user = $this->ensureOwner();
        $this->error = null;
        $this->canRetry = false;

        $message = $this->editingMessageId === null
            ? null
            : $this->conversation->messages()->whereKey($this->editingMessageId)->first();

        if ($message === null || $message->role !== 'user') {
            $this->cancelEdit();

            return;
        }

        $this->validate([
            'editingContent' => ['required', 'string', 'max:5000'],
        ], [
            'editingContent.required' => 'Please type a message first.',
            'editingContent.max' => 'This message is too long. Keep it under 5000 characters.',
        ]);

        if ($usage->hasReachedDailyLimit($user)) {
            $this->error = $usage->dailyLimitMessage();

            return;
        }

        $message->update(['content' => trim($this->editingContent)]);

        $this->conversation->messages()->where('id', '>', $message->id)->delete();

        $this->cancelEdit();
        $this->dispatch('conversation-updated');
        $this->dispatch('message-sent');
    }

    /**
     * Ask for a new reply when the newest message is from the user and has no answer.
     */
    public function retryReply(): void
    {
        $this->ensureOwner();
        $this->error = null;
        $this->canRetry = false;

        $lastMessage = $this->conversation->messages()->orderByDesc('id')->first();

        if ($lastMessage === null || $lastMessage->role !== 'user') {
            return;
        }

        $this->dispatch('message-sent');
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
            'messages' => $this->conversation->messages()->with('attachments')->orderBy('id')->get(),
            'themes' => User::THEMES,
            'project' => $this->conversation->project,
        ]);
    }
}
