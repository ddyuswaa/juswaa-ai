<?php


/**
 * Manages the custom instructions Livewire component.
 */

namespace App\Livewire\Settings;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Component;

class CustomInstructions extends Component
{
    public string $tone = 'friendly';

    public string $language = 'English';

    public string $rules = '';

    public string $theme = 'light';

    public function mount(): void
    {
        $user = auth()->user();
        abort_unless($user !== null, 403);

        $this->tone = in_array($user->ai_tone, User::AI_TONES, true) ? $user->ai_tone : 'friendly';
        $this->language = in_array($user->ai_language, User::AI_LANGUAGES, true) ? $user->ai_language : 'English';
        $this->rules = $user->ai_rules ?? '';
        $this->theme = array_key_exists((string) $user->theme, User::THEMES) ? (string) $user->theme : 'light';
    }

    public function save(): void
    {
        $user = auth()->user();
        abort_unless($user !== null, 403);

        $validated = $this->validate([
            'tone' => ['required', 'string', Rule::in(User::AI_TONES)],
            'language' => ['required', 'string', Rule::in(User::AI_LANGUAGES)],
            'rules' => ['nullable', 'string', 'max:1000'],
            'theme' => ['required', 'string', Rule::in(array_keys(User::THEMES))],
        ]);

        $user->update([
            'ai_tone' => $validated['tone'],
            'ai_language' => $validated['language'],
            'ai_rules' => filled($validated['rules']) ? trim($validated['rules']) : null,
            'theme' => $validated['theme'],
        ]);

        $this->dispatch('instructions-saved', theme: $validated['theme']);
    }

    /**
     * Put every AI setting back to its default value and save it.
     */
    public function resetToDefault(): void
    {
        $this->tone = 'friendly';
        $this->language = 'English';
        $this->rules = '';

        $this->save();
    }

    public function render(): View
    {
        return view('livewire.settings.custom-instructions', [
            'tones' => User::AI_TONES,
            'languages' => User::AI_LANGUAGES,
            'themes' => User::THEMES,
        ]);
    }
}
