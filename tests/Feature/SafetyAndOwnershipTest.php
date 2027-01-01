<?php


/**
 * Covers safety and ownership test behavior with automated tests.
 */

namespace Tests\Feature;

use App\Livewire\Chat;
use App\Livewire\ChatSidebar;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Services\ClaudeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SafetyAndOwnershipTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_can_create_and_use_session_owned_chats(): void
    {
        $response = $this->get('/');

        $conversation = Conversation::firstOrFail();

        $response->assertRedirect(route('chats.show', $conversation));
        $this->assertNull($conversation->owner_id);
        $this->assertSame(session()->getId(), $conversation->session_id);
        $this->get('/chats')->assertOk();
        $this->get(route('chats.show', $conversation))->assertOk();
        $this->get(route('chats.export', $conversation))->assertOk();
        $this->post('/chats')->assertRedirect(route('chats.show', Conversation::latest('id')->first()));

        $this->mock(ClaudeService::class)
            ->shouldReceive('chat')
            ->once()
            ->withArgs(fn (array $history, ?User $user): bool => $user === null)
            ->andReturn('Hello from Juswaa AI.');

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->set('input', 'Hello')
            ->call('send')
            ->call('getReply')
            ->assertSet('error', null);

        $this->assertSame(['Hello', 'Hello from Juswaa AI.'], $conversation->messages()->orderBy('id')->pluck('content')->all());
    }

    public function test_guest_cannot_read_another_session_chat(): void
    {
        $conversation = Conversation::create([
            'session_id' => 'another-session',
            'title' => 'Private guest chat',
        ]);

        $this->get(route('chats.show', $conversation))->assertForbidden();
        $this->get(route('chats.export', $conversation))->assertForbidden();
        $this->get('/chats')->assertOk()->assertDontSee('Private guest chat');
    }

    public function test_a_user_cannot_read_or_export_another_users_chat(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $conversation = Conversation::create(['owner_id' => $alice->id, 'title' => 'Alice secret']);
        Message::create(['conversation_id' => $conversation->id, 'role' => 'user', 'content' => 'private']);

        $this->actingAs($bob);

        $this->get(route('chats.show', $conversation))->assertForbidden();
        $this->get(route('chats.export', $conversation))->assertForbidden();
        $this->get('/chats')->assertOk()->assertDontSee('Alice secret');
    }

    public function test_a_user_cannot_send_or_regenerate_in_another_users_chat(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $conversation = Conversation::create(['owner_id' => $alice->id]);
        Message::create(['conversation_id' => $conversation->id, 'role' => 'user', 'content' => 'hi']);
        Message::create(['conversation_id' => $conversation->id, 'role' => 'assistant', 'content' => 'hello']);

        $this->actingAs($bob);

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->assertForbidden();

        $this->assertSame(2, $conversation->messages()->count());
    }

    public function test_a_user_cannot_rename_or_delete_another_users_chat(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $conversation = Conversation::create(['owner_id' => $alice->id, 'title' => 'Alice chat']);

        $this->actingAs($bob);

        Livewire::test(ChatSidebar::class)
            ->call('startRename', $conversation->id)
            ->assertForbidden();

        Livewire::test(ChatSidebar::class)
            ->set('editingId', $conversation->id)
            ->set('editingTitle', 'Hacked')
            ->call('saveRename')
            ->assertForbidden();

        Livewire::test(ChatSidebar::class)
            ->call('delete', $conversation->id)
            ->assertForbidden();

        $this->assertDatabaseHas('conversations', [
            'id' => $conversation->id,
            'title' => 'Alice chat',
        ]);
    }

    public function test_daily_limit_blocks_the_next_message_and_is_stored_per_user(): void
    {
        config(['services.ai.daily_limit' => 1]);

        $user = User::factory()->create();
        $conversation = Conversation::create(['owner_id' => $user->id]);
        $this->actingAs($user);

        $this->mock(ClaudeService::class)
            ->shouldReceive('chat')
            ->once()
            ->andReturn('First reply.');

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->set('input', 'First message')
            ->call('send')
            ->call('getReply')
            ->assertSet('error', null);

        $fresh = $user->fresh();
        $this->assertSame(1, (int) $fresh->daily_messages_used);
        $this->assertSame(now()->toDateString(), $fresh->daily_messages_date->toDateString());

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->set('input', 'Second message')
            ->call('send')
            ->assertSet('error', "You've reached today's message limit (1 per day). Please come back tomorrow.");

        // The blocked message must not be saved: one user + one assistant message.
        $this->assertSame(2, $conversation->messages()->count());
    }

    public function test_per_minute_rate_limit_blocks_rapid_sends(): void
    {
        config(['services.ai.per_minute_limit' => 1]);

        $user = User::factory()->create();
        $conversation = Conversation::create(['owner_id' => $user->id]);
        $this->actingAs($user);

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->set('input', 'First')
            ->call('send')
            ->assertSet('error', null)
            ->set('input', 'Second')
            ->call('send');

        $this->assertSame(1, $conversation->messages()->count());
    }

    public function test_history_sent_to_ai_is_limited_to_30_messages_and_starts_with_a_user_message(): void
    {
        $user = User::factory()->create();
        $conversation = Conversation::create(['owner_id' => $user->id]);
        $this->actingAs($user);

        // 40 old messages starting with an assistant message, then a new question.
        for ($i = 0; $i < 40; $i++) {
            Message::create([
                'conversation_id' => $conversation->id,
                'role' => $i % 2 === 0 ? 'assistant' : 'user',
                'content' => 'old '.$i,
            ]);
        }

        $captured = null;
        $this->mock(ClaudeService::class)
            ->shouldReceive('chat')
            ->once()
            ->withArgs(function (array $history) use (&$captured): bool {
                $captured = $history;

                return true;
            })
            ->andReturn('Fresh reply.');

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->set('input', 'New question')
            ->call('send')
            ->call('getReply')
            ->assertSet('error', null);

        $this->assertNotNull($captured);
        $this->assertLessThanOrEqual(30, count($captured));
        $this->assertSame('user', $captured[0]['role']);
        $this->assertSame('New question', end($captured)['content']);
    }

    public function test_regenerate_replaces_only_the_newest_assistant_reply(): void
    {
        $user = User::factory()->create();
        $conversation = Conversation::create(['owner_id' => $user->id]);
        Message::create(['conversation_id' => $conversation->id, 'role' => 'user', 'content' => 'Hi']);
        Message::create(['conversation_id' => $conversation->id, 'role' => 'assistant', 'content' => 'Old reply']);
        $this->actingAs($user);

        $this->mock(ClaudeService::class)
            ->shouldReceive('chat')
            ->once()
            ->andReturn('New reply.');

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->call('regenerate')
            ->assertSet('error', null);

        $this->assertSame(
            ['Hi', 'New reply.'],
            $conversation->messages()->orderBy('id')->pluck('content')->all()
        );
    }

    public function test_regenerate_does_nothing_when_the_last_message_is_from_the_user(): void
    {
        $user = User::factory()->create();
        $conversation = Conversation::create(['owner_id' => $user->id]);
        Message::create(['conversation_id' => $conversation->id, 'role' => 'user', 'content' => 'Hi']);
        $this->actingAs($user);

        $this->mock(ClaudeService::class)->shouldNotReceive('chat');

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->call('regenerate');

        $this->assertSame(1, $conversation->messages()->count());
    }

    public function test_sidebar_rename_and_delete_work_for_the_owner(): void
    {
        $user = User::factory()->create();
        $conversation = Conversation::create(['owner_id' => $user->id, 'title' => 'Old title']);
        $this->actingAs($user);

        Livewire::test(ChatSidebar::class)
            ->call('startRename', $conversation->id)
            ->set('editingTitle', 'New title')
            ->call('saveRename');

        $this->assertSame('New title', $conversation->fresh()->title);

        Livewire::test(ChatSidebar::class)
            ->call('delete', $conversation->id);

        $this->assertDatabaseMissing('conversations', ['id' => $conversation->id]);
    }

    public function test_guest_can_manage_only_chats_from_their_session(): void
    {
        $conversation = Conversation::create([
            'session_id' => session()->getId(),
            'title' => 'My guest chat',
        ]);

        Livewire::test(ChatSidebar::class)
            ->call('startRename', $conversation->id)
            ->set('editingTitle', 'Renamed guest chat')
            ->call('saveRename');

        $this->assertSame('Renamed guest chat', $conversation->fresh()->title);

        $otherConversation = Conversation::create([
            'session_id' => 'another-session',
            'title' => 'Another guest chat',
        ]);

        Livewire::test(ChatSidebar::class)
            ->call('delete', $otherConversation->id)
            ->assertForbidden();

        $this->assertModelExists($otherConversation);
    }

    public function test_theme_update_route_validates_and_saves_the_theme(): void
    {
        $user = User::factory()->create(['theme' => null]);

        $this->actingAs($user)->postJson(route('theme.update'), ['theme' => 'forest'])->assertNoContent();
        $this->assertSame('forest', $user->fresh()->theme);

        $this->actingAs($user)->postJson(route('theme.update'), ['theme' => 'neon'])->assertUnprocessable();
        $this->assertSame('forest', $user->fresh()->theme);

        auth()->logout();
        $this->postJson(route('theme.update'), ['theme' => 'dark'])->assertUnauthorized();
    }

    public function test_chat_set_theme_rejects_invalid_values(): void
    {
        $user = User::factory()->create(['theme' => 'light']);
        $this->actingAs($user);

        Livewire::test(Chat::class, ['conversation' => Conversation::create(['owner_id' => $user->id])])
            ->call('setTheme', 'neon')
            ->assertHasErrors(['theme']);

        $this->assertSame('light', $user->fresh()->theme);
    }
}
