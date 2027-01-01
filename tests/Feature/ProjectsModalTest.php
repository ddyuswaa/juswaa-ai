<?php


/**
 * Covers projects modal test behavior with automated tests.
 */

namespace Tests\Feature;

use App\Livewire\ChatSidebar;
use App\Livewire\Projects;
use App\Livewire\ProjectsModal;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProjectsModalTest extends TestCase
{
    use RefreshDatabase;

    public function test_projects_modal_opens_and_closes_without_leaving_the_chat(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        Livewire::test(ProjectsModal::class)
            ->assertSet('open', false)
            ->dispatch('open-projects-modal')
            ->assertSet('open', true)
            ->assertSee('Projects')
            ->assertSee('Close projects')
            ->call('closeModal')
            ->assertSet('open', false);
    }

    public function test_chat_page_sidebar_opens_projects_in_a_modal_and_has_no_memory_link(): void
    {
        $user = User::factory()->create();
        $conversation = Conversation::create(['owner_id' => $user->id]);
        $this->actingAs($user);

        $this->get(route('chats.show', $conversation))
            ->assertOk()
            ->assertSee('data-projects-trigger', false)
            ->assertSee('open-projects-modal', false)
            ->assertSeeLivewire(ProjectsModal::class)
            ->assertDontSee('href="'.route('settings.memory').'"', false);

        Livewire::test(ChatSidebar::class)
            ->assertSee('data-projects-trigger', false)
            ->assertSee('data-settings-trigger', false)
            ->assertDontSee(route('settings.memory'), false)
            ->assertDontSee(route('projects.index'), false);
    }

    public function test_guest_sees_a_sign_in_message_in_the_projects_modal(): void
    {
        Livewire::test(ProjectsModal::class)
            ->dispatch('open-projects-modal')
            ->assertSet('open', true)
            ->assertSee('Projects are saved to your account.');
    }

    public function test_projects_actions_tell_the_modal_to_clear_unsaved_changes(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        Livewire::test(Projects::class)
            ->set('createName', 'Thesis')
            ->call('create')
            ->assertDispatched('projects-saved');
    }
}
