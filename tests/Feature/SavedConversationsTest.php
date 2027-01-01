<?php


/**
 * Covers saved conversations test behavior with automated tests.
 */

namespace Tests\Feature;

use App\Livewire\ChatSidebar;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SavedConversationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_save_and_unsave_a_chat(): void
    {
        $user = User::factory()->create();
        $conversation = Conversation::create(['owner_id' => $user->id, 'title' => 'Budget plan']);
        $this->actingAs($user);

        Livewire::test(ChatSidebar::class)
            ->call('toggleSaved', $conversation->id);

        $this->assertNotNull($conversation->fresh()->saved_at);

        Livewire::test(ChatSidebar::class)
            ->call('toggleSaved', $conversation->id);

        $this->assertNull($conversation->fresh()->saved_at);
    }

    public function test_deleting_the_open_chat_removes_its_messages_and_uploaded_files(): void
    {
        Storage::fake('local');

        $user = User::factory()->create();
        $conversation = Conversation::create(['owner_id' => $user->id, 'title' => 'Chat with attachment']);
        $message = Message::create([
            'conversation_id' => $conversation->id,
            'role' => 'user',
            'content' => 'What is in this image?',
            'image_path' => 'chat-images/'.$conversation->id.'/random-image.png',
        ]);
        Storage::disk('local')->put($message->image_path, 'image bytes');
        Storage::disk('local')->put('chat-images/'.$conversation->id.'/orphaned-file.png', 'orphaned bytes');

        $this->actingAs($user);

        Livewire::test(ChatSidebar::class)
            ->set('current', $conversation->id)
            ->call('delete', $conversation->id)
            ->assertRedirect(route('chats.index', absolute: false));

        $this->assertDatabaseMissing('conversations', ['id' => $conversation->id]);
        $this->assertDatabaseMissing('messages', ['id' => $message->id]);
        $this->assertSame([], Storage::disk('local')->allFiles('chat-images/'.$conversation->id));
    }

    public function test_the_saved_filter_shows_only_saved_chats(): void
    {
        $user = User::factory()->create();
        Conversation::create(['owner_id' => $user->id, 'title' => 'Saved notes', 'saved_at' => now()]);
        Conversation::create(['owner_id' => $user->id, 'title' => 'Unsaved notes']);
        $this->actingAs($user);

        Livewire::test(ChatSidebar::class)
            ->assertSee('Unsaved notes')
            ->call('showSaved')
            ->assertSet('filter', 'saved')
            ->assertSee('Saved notes')
            ->assertDontSee('Unsaved notes')
            ->call('showAll')
            ->assertSee('Unsaved notes');
    }

    public function test_the_saved_filter_shows_how_many_chats_are_saved(): void
    {
        $user = User::factory()->create();
        Conversation::create(['owner_id' => $user->id, 'saved_at' => now()]);
        Conversation::create(['owner_id' => $user->id, 'saved_at' => now()]);
        Conversation::create(['owner_id' => $user->id]);
        $this->actingAs($user);

        Livewire::test(ChatSidebar::class)
            ->assertViewHas('savedCount', 2);
    }

    public function test_search_only_matches_saved_chats_when_the_saved_filter_is_on(): void
    {
        $user = User::factory()->create();
        Conversation::create(['owner_id' => $user->id, 'title' => 'Budget plan', 'saved_at' => now()]);
        Conversation::create(['owner_id' => $user->id, 'title' => 'Budget trip']);
        $this->actingAs($user);

        Livewire::test(ChatSidebar::class)
            ->call('showSaved')
            ->set('search', 'budget')
            ->assertSee('Budget plan')
            ->assertDontSee('Budget trip');
    }

    public function test_the_saved_filter_shows_an_empty_state(): void
    {
        $user = User::factory()->create();
        Conversation::create(['owner_id' => $user->id, 'title' => 'Budget plan']);
        $this->actingAs($user);

        Livewire::test(ChatSidebar::class)
            ->call('showSaved')
            ->assertSee('No saved chats yet.')
            ->assertDontSee('Budget plan');
    }

    public function test_a_user_cannot_save_another_users_chat(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $conversation = Conversation::create(['owner_id' => $alice->id, 'title' => 'Alice chat']);

        $this->actingAs($bob);

        Livewire::test(ChatSidebar::class)
            ->call('toggleSaved', $conversation->id)
            ->assertForbidden();

        $this->assertNull($conversation->fresh()->saved_at);
    }

    public function test_a_guest_can_save_only_chats_from_their_session(): void
    {
        $mine = Conversation::create(['session_id' => session()->getId(), 'title' => 'My guest chat']);
        $other = Conversation::create(['session_id' => 'another-session', 'title' => 'Another guest chat']);

        Livewire::test(ChatSidebar::class)
            ->call('toggleSaved', $mine->id);

        $this->assertNotNull($mine->fresh()->saved_at);

        Livewire::test(ChatSidebar::class)
            ->call('toggleSaved', $other->id)
            ->assertForbidden();

        $this->assertNull($other->fresh()->saved_at);
    }
}
