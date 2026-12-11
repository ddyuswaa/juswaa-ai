<?php

namespace Tests\Feature;

use App\Livewire\Chat;
use App\Livewire\ChatSidebar;
use App\Models\Conversation;
use App\Services\ClaudeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class ConversationDefaultTitleTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_conversation_defaults_to_new_chat_title(): void
    {
        $response = $this->post('/chats');

        $conversation = Conversation::firstOrFail();

        $response->assertRedirect(route('chats.show', $conversation));
        $this->assertSame('New Chat', $conversation->title);
    }

    public function test_sending_first_message_replaces_default_title(): void
    {
        $conversation = Conversation::create([
            'user_id' => (string) Str::uuid(),
            'session_id' => 'test-session',
        ])->fresh();

        $this->mock(ClaudeService::class)
            ->shouldReceive('chat')
            ->once()
            ->andReturn('Here is a reply.');

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->set('input', 'Tell me a joke')
            ->call('send')
            ->assertHasNoErrors()
            ->assertDispatched('conversation-updated');

        $this->assertSame('Tell me a joke', $conversation->fresh()->title);
    }

    public function test_sending_message_keeps_custom_title(): void
    {
        $conversation = Conversation::create([
            'user_id' => (string) Str::uuid(),
            'session_id' => 'test-session',
            'title' => 'My Custom Title',
        ]);

        $this->mock(ClaudeService::class)
            ->shouldReceive('chat')
            ->once()
            ->andReturn('Here is another reply.');

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->set('input', 'Follow up question')
            ->call('send')
            ->assertHasNoErrors();

        $this->assertSame('My Custom Title', $conversation->fresh()->title);
    }

    public function test_daily_message_limit_shows_a_friendly_error_without_sending_another_message(): void
    {
        $this->startSession();
        config(['services.ai.daily_limit' => 1]);

        $sessionId = session()->getId();
        $conversation = Conversation::create([
            'user_id' => (string) Str::uuid(),
            'session_id' => $sessionId,
        ]);
        $limiterKey = 'chat-daily:' . $sessionId . ':' . now()->toDateString();

        RateLimiter::clear($limiterKey);

        $claude = $this->mock(ClaudeService::class);
        $claude->shouldReceive('chat')->once()->andReturn('First reply.');

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->set('input', 'First message')
            ->call('send')
            ->set('input', 'Second message')
            ->call('send')
            ->assertSet('error', "You've reached today's message limit (1 per day). Please come back tomorrow.");

        $this->assertSame(2, $conversation->messages()->count());
        RateLimiter::clear($limiterKey);
    }

    public function test_sidebar_refreshes_title_when_conversation_is_updated(): void
    {
        $this->startSession();

        $conversation = Conversation::create([
            'user_id' => (string) Str::uuid(),
            'session_id' => session()->getId(),
        ])->fresh();

        $sidebar = Livewire::test(ChatSidebar::class, ['current' => $conversation->id])
            ->assertSee('New Chat');

        $conversation->update(['title' => 'anong tawag sa mabagal sa kalsada?']);

        $sidebar->dispatch('conversation-updated')
            ->assertSee('anong tawag sa mabagal sa kalsada?')
            ->assertDontSee('New Chat');
    }
}
