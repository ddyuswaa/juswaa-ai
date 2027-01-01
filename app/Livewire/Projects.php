<?php


/**
 * Manages the projects Livewire component.
 */

namespace App\Livewire;

use App\Models\Conversation;
use App\Models\Project;
use App\Models\ProjectFile;
use App\Models\User;
use App\Services\PdfTextExtractor;
use App\Services\ProjectFileText;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

class Projects extends Component
{
    use WithFileUploads;

    /** Maximum reference files kept per project. */
    public const int MAX_FILES = 10;

    /** Maximum length of a project name. */
    public const int MAX_NAME = 60;

    /** Maximum length of the project instructions. */
    public const int MAX_INSTRUCTIONS = 2000;

    /** File types that can be used as project reference files. */
    public const array ALLOWED_EXTENSIONS = ['pdf', 'txt', 'md', 'csv', 'json'];

    public string $createName = '';

    public ?int $editingId = null;

    public string $editingName = '';

    public string $editingInstructions = '';

    /** @var array<int, mixed> Files waiting to be uploaded to the open project. */
    public array $files = [];

    public int|string|null $addChatId = null;

    public ?string $message = null;

    /** True when the component is shown inside the chat modal, which has its own title. */
    public bool $embedded = false;

    public function create(): void
    {
        $user = $this->currentUser();

        $validated = $this->validate([
            'createName' => ['required', 'string', 'max:'.self::MAX_NAME],
        ], [
            'createName.required' => 'Type a project name first.',
            'createName.max' => 'A project name can have up to '.self::MAX_NAME.' characters.',
        ]);

        $project = Project::create([
            'owner_id' => $user->id,
            'name' => trim($validated['createName']),
        ]);

        $this->createName = '';
        $this->message = 'Project created.';

        $this->select($project->id);
    }

    public function select(int $id): void
    {
        $project = $this->findOwnedProject($id);

        $this->editingId = $project->id;
        $this->editingName = $project->name;
        $this->editingInstructions = (string) $project->instructions;
        $this->files = [];
        $this->addChatId = null;
        $this->message = null;
        $this->resetValidation();
        $this->dispatch('projects-saved');
    }

    public function back(): void
    {
        $this->editingId = null;
        $this->editingName = '';
        $this->editingInstructions = '';
        $this->files = [];
        $this->addChatId = null;
        $this->message = null;
        $this->resetValidation();
        $this->dispatch('projects-saved');
    }

    public function save(int $id): void
    {
        $project = $this->findOwnedProject($id);

        $validated = $this->validate([
            'editingName' => ['required', 'string', 'max:'.self::MAX_NAME],
            'editingInstructions' => ['nullable', 'string', 'max:'.self::MAX_INSTRUCTIONS],
        ], [
            'editingName.required' => 'Type a project name first.',
            'editingName.max' => 'A project name can have up to '.self::MAX_NAME.' characters.',
            'editingInstructions.max' => 'Project instructions can have up to '.self::MAX_INSTRUCTIONS.' characters.',
        ]);

        $project->update([
            'name' => trim($validated['editingName']),
            'instructions' => filled($validated['editingInstructions']) ? trim($validated['editingInstructions']) : null,
        ]);

        $this->message = 'Project saved. Its chats will use these settings on the next reply.';
        $this->dispatch('projects-saved');
    }

    public function delete(int $id): void
    {
        $project = $this->findOwnedProject($id);
        $projectId = $project->id;

        $project->delete();

        Storage::disk('local')->deleteDirectory('project-files/'.$projectId);

        if ($this->editingId === $projectId) {
            $this->back();
        }

        $this->message = 'Project deleted. Its chats are kept.';
        $this->dispatch('projects-saved');
    }

    public function uploadFiles(int $id, PdfTextExtractor $pdfTextExtractor, ProjectFileText $fileText): void
    {
        $project = $this->findOwnedProject($id);
        $remaining = self::MAX_FILES - $project->files()->count();

        $this->validate([
            'files' => ['array', 'max:'.max(0, $remaining)],
            'files.*' => [
                'file',
                'max:5120',
                'extensions:'.implode(',', self::ALLOWED_EXTENSIONS),
                'mimetypes:application/pdf,text/plain,text/markdown,text/x-markdown,text/csv,application/csv,application/json',
                static function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! $value instanceof UploadedFile) {
                        return;
                    }

                    $allowedMimeTypes = [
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
            'files.max' => 'A project can have up to '.self::MAX_FILES.' reference files.',
            'files.*.max' => 'Each file must be 5 MB or smaller.',
            'files.*.extensions' => 'Choose a PDF, TXT, MD, CSV, or JSON file.',
            'files.*.mimetypes' => 'This file type does not match its contents. Choose a real supported file.',
            'files.*.uploaded' => 'A file could not be uploaded. Check your connection and try again.',
        ]);

        $stored = 0;

        foreach ($this->files as $file) {
            $name = mb_substr(basename($file->getClientOriginalName()), 0, 255);
            $text = $fileText->extract($file, $pdfTextExtractor);

            if (trim($text) === '') {
                $this->addError('files', "{$name} has no readable text. Try another file.");

                continue;
            }

            $path = $file->store('project-files/'.$project->id, 'local');

            $project->files()->create([
                'name' => $name,
                'path' => $path,
                'text' => $text,
            ]);

            $stored++;
        }

        $this->files = [];

        if ($stored > 0) {
            $this->message = $stored === 1 ? 'Reference file added.' : "{$stored} reference files added.";
        }

        $this->dispatch('projects-saved');
    }

    public function removeFile(int $id, int $fileId): void
    {
        $project = $this->findOwnedProject($id);

        $file = ProjectFile::findOrFail($fileId);
        abort_unless((int) $file->project_id === (int) $project->id, 403);

        Storage::disk('local')->delete($file->path);
        $file->delete();

        $this->message = 'Reference file removed.';
        $this->dispatch('projects-saved');
    }

    public function addChat(int $id, int|string|null $conversationId = null): void
    {
        $project = $this->findOwnedProject($id);
        $conversationId ??= $this->addChatId;

        if ($conversationId === null || $conversationId === '') {
            $this->addError('addChatId', 'Choose a chat first.');

            return;
        }

        $conversation = $this->findOwnedConversation($conversationId);

        $conversation->update(['project_id' => $project->id]);

        $this->addChatId = null;
        $this->resetValidation('addChatId');
        $this->message = 'Chat added to this project. Its next reply will use the project context.';
        $this->dispatch('projects-saved');
    }

    public function removeChat(int $id, int|string $conversationId): void
    {
        $project = $this->findOwnedProject($id);

        if ($conversationId === null || $conversationId === '') {
            return;
        }

        $conversation = $this->findOwnedConversation($conversationId);

        abort_unless((int) $conversation->project_id === (int) $project->id, 403);

        $conversation->update(['project_id' => null]);

        $this->message = 'Chat removed from this project.';
        $this->dispatch('projects-saved');
    }

    public function render(): View
    {
        $user = $this->currentUser();
        $selected = $this->editingId === null ? null : $this->findOwnedProject($this->editingId);

        return view('livewire.projects', [
            'projects' => $user->projects()->withCount(['files', 'conversations'])->latest('id')->get(),
            'selected' => $selected?->load(['files', 'conversations']),
            'availableChats' => $selected === null
                ? collect()
                : $user->conversations()->whereNull('project_id')->latest('id')->get(['id', 'title']),
            'maxFiles' => self::MAX_FILES,
            'maxInstructions' => self::MAX_INSTRUCTIONS,
        ]);
    }

    private function currentUser(): User
    {
        $user = auth()->user();
        abort_unless($user !== null, 403);

        return $user;
    }

    private function findOwnedProject(int|string|null $id): Project
    {
        $user = $this->currentUser();
        $project = Project::findOrFail($id);

        abort_unless((int) $project->owner_id === (int) $user->id, 403);

        return $project;
    }

    private function findOwnedConversation(int|string|null $id): Conversation
    {
        $user = $this->currentUser();
        $conversation = Conversation::findOrFail($id);

        abort_unless((int) $conversation->owner_id === (int) $user->id, 403);

        return $conversation;
    }
}
