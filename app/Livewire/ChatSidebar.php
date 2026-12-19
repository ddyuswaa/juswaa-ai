<?php

namespace App\Livewire;

use App\Models\Conversation;
use Livewire\Attributes\On;
use Livewire\Component;

class ChatSidebar extends Component
{
    // ID of the conversation currently open in the chat.
    public int|string|null $current = null;

    // ID of the conversation currently being renamed.
    public int|string|null $editingId = null;

    // Temporary title value shown in the rename input.
    public string $editingTitle = '';

    /**
     * Load a conversation's title into the rename form.
     */
    public function startRename(int|string $id): void
    {
        $chat = $this->findOwnedConversation($id);
        $this->editingId = $chat->id;
        $this->editingTitle = $chat->title;
    }

    /**
     * Validate and save the edited conversation title.
     */
    public function saveRename(): void
    {
        $this->validate([
            'editingTitle' => 'required|string|max:100',
        ]);

        abort_if($this->editingId === null, 403);

        $this->findOwnedConversation($this->editingId)
            ->update(['title' => trim($this->editingTitle)]);

        $this->cancelRename();
    }

    /**
     * Exit rename mode and clear any validation errors.
     */
    public function cancelRename(): void
    {
        $this->reset('editingId', 'editingTitle');
        $this->resetValidation();
    }

    /**
     * Delete a conversation and return to the chat index if it was open.
     */
    public function delete(int|string $id): void
    {
        $this->findOwnedConversation($id)->delete();

        if ($id == $this->current) {
            $this->redirectRoute('chats.index');
        }

        $this->dispatch('conversation-updated');
    }

    /**
     * Refresh the sidebar when a conversation is updated elsewhere.
     */
    #[On('conversation-updated')]
    public function refresh(): void
    {
        // The render method reloads the list.
    }

    public function render()
    {
        $user = auth()->user();

        return view('livewire.chat-sidebar', [
            'conversations' => Conversation::query()
                ->when($user !== null, fn ($query) => $query->where('owner_id', $user->id))
                ->when($user === null, fn ($query) => $query->whereNull('owner_id')->where('session_id', session()->getId()))
                ->latest()
                ->get(),
        ]);
    }

    private function findOwnedConversation(int|string|null $id): Conversation
    {
        $conversation = Conversation::findOrFail($id);

        if (auth()->check()) {
            abort_unless((int) $conversation->owner_id === (int) auth()->id(), 403);
        } else {
            abort_unless(
                $conversation->owner_id === null && hash_equals((string) $conversation->session_id, session()->getId()),
                403
            );
        }

        return $conversation;
    }
}
