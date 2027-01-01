<?php


/**
 * Covers chat search test behavior with automated tests.
 */

namespace Tests\Feature;

use App\Livewire\ChatSidebar;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ChatSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_filters_chats_by_title(): void
    {
        $user = User::factory()->create();
        Conversation::create(['owner_id' => $user->id, 'title' => 'Budget plan for May']);
        Conversation::create(['owner_id' => $user->id, 'title' => 'Trip to Bohol']);
        $this->actingAs($user);

        Livewire::test(ChatSidebar::class)
            ->set('search', 'budget')
            ->assertSee('Budget plan for May')
            ->assertDontSee('Trip to Bohol');
    }

    public function test_search_filters_chats_by_message_text(): void
    {
        $user = User::factory()->create();
        $withMatch = Conversation::create(['owner_id' => $user->id, 'title' => 'First chat']);
        $withoutMatch = Conversation::create(['owner_id' => $user->id, 'title' => 'Second chat']);

        Message::create([
            'conversation_id' => $withMatch->id,
            'role' => 'user',
            'content' => 'Can you help me fix my monthly budget?',
        ]);
        Message::create([
            'conversation_id' => $withoutMatch->id,
            'role' => 'user',
            'content' => 'Tell me about the weather.',
        ]);

        $this->actingAs($user);

        Livewire::test(ChatSidebar::class)
            ->set('search', 'budget')
            ->assertSee('First chat')
            ->assertDontSee('Second chat');
    }

    public function test_search_shows_why_each_chat_matched(): void
    {
        $user = User::factory()->create();
        Conversation::create(['owner_id' => $user->id, 'title' => 'Monthly budget']);
        $byMessage = Conversation::create(['owner_id' => $user->id, 'title' => 'First chat']);

        Message::create([
            'conversation_id' => $byMessage->id,
            'role' => 'user',
            'content' => 'I want to grow my savings and make a budget this month.',
        ]);

        $this->actingAs($user);

        Livewire::test(ChatSidebar::class)
            ->set('search', 'budget')
            ->assertSee('Matches the title')
            ->assertSee('budget this month')
            ->assertSee('Monthly budget')
            ->assertSee('First chat');
    }

    public function test_search_shows_an_empty_state(): void
    {
        $user = User::factory()->create();
        Conversation::create(['owner_id' => $user->id, 'title' => 'Budget plan']);
        $this->actingAs($user);

        Livewire::test(ChatSidebar::class)
            ->set('search', 'zebra')
            ->assertSee('No chats match your search.')
            ->assertDontSee('Budget plan');
    }

    public function test_clear_search_shows_all_chats_again(): void
    {
        $user = User::factory()->create();
        Conversation::create(['owner_id' => $user->id, 'title' => 'Budget plan']);
        Conversation::create(['owner_id' => $user->id, 'title' => 'Trip to Bohol']);
        $this->actingAs($user);

        Livewire::test(ChatSidebar::class)
            ->set('search', 'budget')
            ->assertDontSee('Trip to Bohol')
            ->call('clearSearch')
            ->assertSet('search', '')
            ->assertSee('Budget plan')
            ->assertSee('Trip to Bohol');
    }

    public function test_search_does_not_show_another_users_chat(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        Conversation::create(['owner_id' => $alice->id, 'title' => 'Secret plan for Alice']);
        Conversation::create(['owner_id' => $bob->id, 'title' => 'Secret plan for Bob']);

        $this->actingAs($bob);

        Livewire::test(ChatSidebar::class)
            ->set('search', 'secret')
            ->assertSee('Secret plan for Bob')
            ->assertDontSee('Secret plan for Alice');
    }

    public function test_search_only_shows_chats_from_the_guest_session(): void
    {
        Conversation::create(['session_id' => session()->getId(), 'title' => 'Project notes for me']);
        Conversation::create(['session_id' => 'another-session', 'title' => 'Project notes for someone else']);

        Livewire::test(ChatSidebar::class)
            ->set('search', 'project')
            ->assertSee('Project notes for me')
            ->assertDontSee('Project notes for someone else');
    }
}
