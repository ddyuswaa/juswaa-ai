<?php


/**
 * Manages the memories Livewire component.
 */

namespace App\Livewire\Settings;

use App\Models\Memory;
use App\Models\User;
use App\Services\MemoryManager;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Memories extends Component
{
    public bool $memoryEnabled = true;

    public int|string|null $editingId = null;

    public string $editingContent = '';

    public function mount(): void
    {
        $this->memoryEnabled = (bool) $this->currentUser()->memory_enabled;
    }

    public function toggleMemory(): void
    {
        $user = $this->currentUser();
        $this->memoryEnabled = ! $this->memoryEnabled;
        $user->update(['memory_enabled' => $this->memoryEnabled]);
    }

    public function startEdit(int|string $id): void
    {
        $memory = $this->findOwnedMemory($id);
        $this->editingId = $memory->id;
        $this->editingContent = $memory->content;
        $this->resetValidation();
    }

    public function cancelEdit(): void
    {
        $this->reset('editingId', 'editingContent');
        $this->resetValidation();
    }

    public function saveEdit(MemoryManager $memoryManager): void
    {
        $memory = $this->findOwnedMemory($this->editingId);

        $validated = $this->validate([
            'editingContent' => ['required', 'string', 'max:'.MemoryManager::MAX_LENGTH],
        ], [
            'editingContent.required' => 'Type the memory first.',
            'editingContent.max' => 'A memory can have up to '.MemoryManager::MAX_LENGTH.' characters.',
        ]);

        $content = $memoryManager->clean($validated['editingContent']);

        if ($content === '') {
            $this->addError('editingContent', 'Type the memory first.');

            return;
        }

        if ($memoryManager->isSensitive($content)) {
            $this->addError('editingContent', 'Do not save passwords, ID numbers, payment details, or health information.');

            return;
        }

        if ($memoryManager->isDuplicate($this->currentUser(), $content, $memory->id)) {
            $this->addError('editingContent', 'That memory already exists.');

            return;
        }

        $memory->update(['content' => $content]);
        $this->cancelEdit();
    }

    public function delete(int|string $id): void
    {
        $memory = $this->findOwnedMemory($id);
        $memory->delete();

        if ((string) $this->editingId === (string) $memory->id) {
            $this->cancelEdit();
        }
    }

    public function render(): View
    {
        $user = $this->currentUser();

        return view('livewire.settings.memories', [
            'memories' => $user->memories()->orderByDesc('id')->get(),
            'maxMemories' => MemoryManager::MAX_MEMORIES,
            'maxLength' => MemoryManager::MAX_LENGTH,
        ]);
    }

    private function currentUser(): User
    {
        $user = auth()->user();
        abort_unless($user !== null, 403);

        return $user;
    }

    private function findOwnedMemory(int|string|null $id): Memory
    {
        $user = $this->currentUser();
        $memory = Memory::findOrFail($id);

        abort_unless((int) $memory->user_id === (int) $user->id, 403);

        return $memory;
    }
}
