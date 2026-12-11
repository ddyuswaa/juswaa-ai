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
        $chat = Conversation::where('session_id', session()->getId())->findOrFail($id);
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

        Conversation::where('session_id', session()->getId())
            ->findOrFail($this->editingId)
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
        Conversation::where('session_id', session()->getId())->findOrFail($id)->delete();

        if ($id == $this->current) {
            $this->redirectRoute('chats.index');
        }
    }

    /**
     * Refresh the sidebar when a conversation is updated elsewhere.
     */
    #[On('conversation-updated')]
    public function refresh()
    {
        //
    }

    /**
     * Render the chat sidebar view.
     */
    public function render()
    {
        return view('livewire.chat-sidebar', [
            'conversations' => Conversation::where('session_id', session()->getId())
                ->latest()
                ->get(),
        ]);
    }
}
