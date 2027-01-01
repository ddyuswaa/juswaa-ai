<?php


/**
 * Manages the chat settings Livewire component.
 */

namespace App\Livewire;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Component;

class ChatSettings extends Component
{
    public bool $open = false;

    public string $tab = 'ai';

    public string $tone = 'friendly';

    public string $language = 'English';

    public string $rules = '';

    public string $theme = 'light';

    public ?string $savedMessage = null;

    public function mount(): void
    {
        $this->loadSettings();
    }

    #[On('open-chat-settings')]
    public function openSettings(): void
    {
        $this->loadSettings();
        $this->tab = 'ai';
        $this->savedMessage = null;
        $this->resetValidation();
        $this->open = true;
        $this->dispatch('chat-settings-opened');
    }

    public function closeSettings(): void
    {
        $this->open = false;
        $this->savedMessage = null;
        $this->resetValidation();
    }

    /**
     * Save tone, reply language, and custom instructions for the signed-in user.
     */
    public function saveAi(): void
    {
        $user = $this->currentUser();

        $validated = $this->validate([
            'tone' => ['required', 'string', Rule::in(User::AI_TONES)],
            'language' => ['required', 'string', Rule::in(User::AI_LANGUAGES)],
            'rules' => ['nullable', 'string', 'max:1000'],
        ]);

        $rules = filled($validated['rules']) ? trim($validated['rules']) : null;

        $user->update([
            'ai_tone' => $validated['tone'],
            'ai_language' => $validated['language'],
            'ai_rules' => $rules,
        ]);

        $this->rules = $rules ?? '';
        $this->savedMessage = 'Saved. Your next reply uses these settings.';
        $this->dispatch('chat-settings-saved');
    }

    /**
     * Save the selected color theme for the signed-in user.
     */
    public function saveAppearance(): void
    {
        $user = $this->currentUser();

        $validated = $this->validate([
            'theme' => ['required', 'string', Rule::in(array_keys(User::THEMES))],
        ]);

        $user->update(['theme' => $validated['theme']]);

        $this->savedMessage = 'Theme saved.';
        $this->dispatch('instructions-saved', theme: $validated['theme']);
        $this->dispatch('chat-settings-saved');
    }

    public function render(): View
    {
        return view('livewire.chat-settings', [
            'tones' => User::AI_TONES,
            'languages' => User::AI_LANGUAGES,
            'themes' => User::THEMES,
            'isSignedIn' => auth()->check(),
        ]);
    }

    private function loadSettings(): void
    {
        $user = auth()->user();

        $this->tone = in_array($user?->ai_tone, User::AI_TONES, true) ? $user->ai_tone : 'friendly';
        $this->language = in_array($user?->ai_language, User::AI_LANGUAGES, true) ? $user->ai_language : 'English';
        $this->rules = $user?->ai_rules ?? '';
        $this->theme = array_key_exists((string) $user?->theme, User::THEMES) ? (string) $user->theme : 'light';
    }

    private function currentUser(): User
    {
        $user = auth()->user();
        abort_unless($user !== null, 403);

        return $user;
    }
}
