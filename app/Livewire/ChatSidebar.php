<?php

namespace App\Livewire;

use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\On;
use Livewire\Component;

class ChatSidebar extends Component
{
    /** Characters shown around the matched word in a message hint. */
    public const int SEARCH_HINT_LENGTH = 60;

    // ID of the conversation currently open in the chat.
    public int|string|null $current = null;

    // ID of the conversation currently being renamed.
    public int|string|null $editingId = null;

    // Temporary title value shown in the rename input.
    public string $editingTitle = '';

    // Text typed into the sidebar search box.
    public string $search = '';

    // Which list the sidebar shows: 'all' for every chat, 'saved' for saved chats only.
    public string $filter = 'all';

    // Settings modal state and its custom instructions field.
    public bool $showSettings = false;

    public string $instructions = '';

    public ?string $settingsMessage = null;

    /**
     * Open the settings modal with the saved custom instructions.
     */
    public function openSettings(): void
    {
        $this->instructions = (string) auth()->user()?->ai_rules;
        $this->settingsMessage = null;
        $this->resetValidation();
        $this->showSettings = true;
    }

    public function closeSettings(): void
    {
        $this->showSettings = false;
        $this->settingsMessage = null;
        $this->resetValidation();
    }

    /**
     * Save the custom instructions for the signed-in user.
     */
    public function saveInstructions(): void
    {
        $user = auth()->user();
        abort_unless($user !== null, 403);

        $validated = $this->validate([
            'instructions' => ['nullable', 'string', 'max:1000'],
        ]);

        $user->update([
            'ai_rules' => filled($validated['instructions']) ? trim($validated['instructions']) : null,
        ]);

        $this->settingsMessage = 'Saved. Your next reply uses these instructions.';
    }

    /**
     * Clear the custom instructions and save, so the default prompt applies again.
     */
    public function resetInstructions(): void
    {
        $user = auth()->user();
        abort_unless($user !== null, 403);

        $this->instructions = '';
        $user->update(['ai_rules' => null]);

        $this->resetValidation();
        $this->settingsMessage = 'Reset to default.';
    }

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
        $conversation = $this->findOwnedConversation($id);
        $conversationId = $conversation->id;
        $conversation->delete();

        Storage::disk('local')->deleteDirectory('chat-images/'.$conversationId);

        if ($id == $this->current) {
            $this->redirectRoute('chats.index');
        }

        $this->dispatch('conversation-updated');
    }

    /**
     * Empty the search box and show every chat again.
     */
    public function clearSearch(): void
    {
        $this->reset('search');
    }

    /**
     * Show every chat in the sidebar.
     */
    public function showAll(): void
    {
        $this->filter = 'all';
    }

    /**
     * Show only saved chats in the sidebar.
     */
    public function showSaved(): void
    {
        $this->filter = 'saved';
    }

    /**
     * Save a chat, or remove it from the saved list if it is already saved.
     */
    public function toggleSaved(int|string $id): void
    {
        $conversation = $this->findOwnedConversation($id);

        $conversation->update([
            'saved_at' => $conversation->saved_at === null ? now() : null,
        ]);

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
        $term = trim($this->search);

        $owned = Conversation::query()
            ->when($user !== null, fn ($query) => $query->where('owner_id', $user->id))
            ->when($user === null, fn ($query) => $query->whereNull('owner_id')->where('session_id', session()->getId()));

        $savedCount = (clone $owned)->whereNotNull('saved_at')->count();

        $conversations = (clone $owned)
            ->when($this->filter === 'saved', fn ($query) => $query->whereNotNull('saved_at'))
            ->latest()
            ->get();

        if ($term === '') {
            return view('livewire.chat-sidebar', [
                'conversations' => $conversations,
                'hints' => [],
                'searching' => false,
                'savedCount' => $savedCount,
            ]);
        }

        $hints = $this->searchHints($conversations, $term);

        return view('livewire.chat-sidebar', [
            'conversations' => $conversations->filter(fn (Conversation $conversation): bool => isset($hints[$conversation->id]))->values(),
            'hints' => $hints,
            'searching' => true,
            'savedCount' => $savedCount,
        ]);
    }

    /**
     * Find the chats that match the search term and say why each one matched.
     *
     * @param  Collection<int, Conversation>  $conversations
     * @return array<int|string, string> Hint text keyed by conversation ID.
     */
    private function searchHints(Collection $conversations, string $term): array
    {
        $hints = [];
        $unmatchedIds = [];

        foreach ($conversations as $conversation) {
            if ($this->contains($conversation->title, $term)) {
                $hints[$conversation->id] = 'Matches the title';

                continue;
            }

            $unmatchedIds[] = $conversation->id;
        }

        if ($unmatchedIds === []) {
            return $hints;
        }

        // One query for every chat, so the sidebar never queries per row.
        $matches = Message::query()
            ->whereIn('conversation_id', $unmatchedIds)
            ->where('content', 'like', '%'.$term.'%')
            ->orderBy('id')
            ->get(['conversation_id', 'content'])
            ->groupBy('conversation_id');

        foreach ($matches as $conversationId => $messages) {
            $hints[$conversationId] = $this->snippet((string) $messages->first()->content, $term);
        }

        return $hints;
    }

    /**
     * Case-insensitive check for the search term inside a string.
     */
    private function contains(?string $value, string $term): bool
    {
        return mb_stripos((string) $value, $term) !== false;
    }

    /**
     * Cut a short piece of text around the matched word for the hint line.
     */
    private function snippet(string $content, string $term): string
    {
        $plain = trim((string) preg_replace('/\s+/u', ' ', $content));
        $position = mb_stripos($plain, $term);

        if ($position === false) {
            return mb_substr($plain, 0, self::SEARCH_HINT_LENGTH * 2);
        }

        $start = max(0, $position - 20);
        $text = mb_substr($plain, $start, self::SEARCH_HINT_LENGTH * 2);

        return ($start > 0 ? '…' : '').$text.($start + self::SEARCH_HINT_LENGTH * 2 < mb_strlen($plain) ? '…' : '');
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
