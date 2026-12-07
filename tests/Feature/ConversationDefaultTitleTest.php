<?php

namespace Tests\Feature;

use App\Livewire\Chat;
use App\Models\Conversation;
use App\Services\ClaudeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class ConversationDefaultTitleTest extends TestCase
{
    use RefreshDatabase;

    public function test_chat_page_displays_ddyuswaa_header_while_new_conversation_keeps_default_title(): void
    {
        $this->startSession();

        $response = $this->followingRedirects()->post('/chats');

        $conversation = Conversation::firstOrFail();

        $response
            ->assertOk()
            ->assertSee('Ddyuswaa')
            ->assertSee('New Chat');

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
            ->assertHasNoErrors();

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
}
