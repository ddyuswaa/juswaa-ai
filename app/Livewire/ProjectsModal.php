<?php


/**
 * Manages the projects modal Livewire component.
 */

namespace App\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

class ProjectsModal extends Component
{
    public bool $open = false;

    #[On('open-projects-modal')]
    public function openModal(): void
    {
        $this->open = true;
    }

    public function closeModal(): void
    {
        $this->open = false;
    }

    public function render(): View
    {
        return view('livewire.projects-modal');
    }
}
