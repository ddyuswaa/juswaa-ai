<?php

namespace App\Livewire\Settings;

use Illuminate\Contracts\View\View;
use Livewire\Component;

class CustomInstructions extends Component
{
    public string $tone = 'friendly';

    public string $language = 'English';

    public string $rules = '';

    public function mount(): void
    {
        $user = auth()->user();

        $this->tone = $user->ai_tone ?? 'friendly';
        $this->language = $user->ai_language ?? 'English';
        $this->rules = $user->ai_rules ?? '';
    }

    public function save(): void
    {
        $validated = $this->validate([
            'tone' => ['required', 'string', 'in:friendly,professional,concise,casual'],
            'language' => ['required', 'string', 'max:60'],
            'rules' => ['nullable', 'string', 'max:3000'],
        ]);

        auth()->user()->update([
            'ai_tone' => $validated['tone'],
            'ai_language' => trim($validated['language']),
            'ai_rules' => filled($validated['rules']) ? trim($validated['rules']) : null,
        ]);

        $this->dispatch('instructions-saved');
    }

    public function render(): View
    {
        return view('livewire.settings.custom-instructions');
    }
}
