<?php


/**
 * Covers conversation default title test behavior with automated tests.
 */

namespace Tests\Feature;

use App\Livewire\Chat;
use App\Livewire\ChatSidebar;
use App\Models\Conversation;
use App\Models\User;
use App\Services\ClaudeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ConversationDefaultTitleTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_conversation_defaults_to_new_chat_title(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->post('/chats');

        $conversation = Conversation::firstOrFail();

        $response->assertRedirect(route('chats.show', $conversation));
        $this->assertSame('New Chat', $conversation->title);
        $this->assertSame($user->id, $conversation->owner_id);
    }

    public function test_sending_first_message_replaces_default_title(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $conversation = Conversation::create([
            'owner_id' => $user->id,
        ])->fresh();

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->set('input', 'Tell me a joke')
            ->call('send')
            ->assertHasNoErrors()
            ->assertDispatched('conversation-updated')
            ->assertDispatched('message-sent');

        $this->assertSame('Tell me a joke', $conversation->fresh()->title);
        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'role' => 'user',
            'content' => 'Tell me a joke',
        ]);
    }

    public function test_sending_message_keeps_custom_title(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $conversation = Conversation::create([
            'owner_id' => $user->id,
            'title' => 'My Custom Title',
        ]);

        $this->mock(ClaudeService::class)
            ->shouldReceive('chat')
            ->once()
            ->andReturn('Here is another reply.');

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->set('input', 'Follow up question')
            ->call('send')
            ->call('getReply')
            ->assertHasNoErrors();

        $this->assertSame('My Custom Title', $conversation->fresh()->title);
    }

    public function test_sidebar_refreshes_title_when_conversation_is_updated(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $conversation = Conversation::create([
            'owner_id' => $user->id,
        ])->fresh();

        $sidebar = Livewire::test(ChatSidebar::class, ['current' => $conversation->id])
            ->assertSee('New Chat');

        $conversation->update(['title' => 'anong tawag sa mabagal sa kalsada?']);

        $sidebar->dispatch('conversation-updated')
            ->assertSee('anong tawag sa mabagal sa kalsada?')
            ->assertDontSee('New Chat');
    }
}
