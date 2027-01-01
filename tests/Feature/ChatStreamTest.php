<?php


/**
 * Covers chat stream test behavior with automated tests.
 */

namespace Tests\Feature;

use App\Exceptions\AiServiceException;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Services\ClaudeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatStreamTest extends TestCase
{
    use RefreshDatabase;

    public function test_stream_sends_chunks_and_saves_the_full_reply(): void
    {
        $user = User::factory()->create();
        $conversation = Conversation::create(['owner_id' => $user->id]);
        Message::create(['conversation_id' => $conversation->id, 'role' => 'user', 'content' => 'Hello']);
        $this->actingAs($user);

        $this->mock(ClaudeService::class, function ($mock): void {
            $mock->shouldReceive('historyFor')->andReturn([]);
            $mock->shouldReceive('streamChat')->once()->andReturn((function () {
                yield 'Hello ';
                yield 'there';
            })());
        });

        $response = $this->post(route('chats.stream', $conversation));

        $response->assertOk();
        $this->assertStringStartsWith('text/event-stream', (string) $response->headers->get('Content-Type'));

        $body = $response->streamedContent();

        $this->assertStringContainsString('data: {"text":"Hello "}', $body);
        $this->assertStringContainsString('data: {"text":"there"}', $body);
        $this->assertStringContainsString('"done":true', $body);

        $this->assertSame(
            'Hello there',
            $conversation->messages()->where('role', 'assistant')->value('content')
        );
        $this->assertSame(1, (int) $user->fresh()->daily_messages_used);
    }

    public function test_a_failed_stream_shows_a_friendly_error_and_saves_nothing(): void
    {
        $user = User::factory()->create();
        $conversation = Conversation::create(['owner_id' => $user->id]);
        Message::create(['conversation_id' => $conversation->id, 'role' => 'user', 'content' => 'Hello']);
        $this->actingAs($user);

        $this->mock(ClaudeService::class, function ($mock): void {
            $mock->shouldReceive('historyFor')->andReturn([]);
            $mock->shouldReceive('streamChat')->once()
                ->andThrow(new AiServiceException('The AI is busy right now. Please wait a moment and try again.'));
        });

        $response = $this->post(route('chats.stream', $conversation));

        $body = $response->streamedContent();

        $this->assertStringContainsString('The AI is busy right now. Please wait a moment and try again.', $body);
        $this->assertStringNotContainsString('"done":true', $body);
        $this->assertDatabaseMissing('messages', [
            'conversation_id' => $conversation->id,
            'role' => 'assistant',
        ]);
        $this->assertSame(1, $conversation->messages()->count());
        $this->assertSame(0, (int) $user->fresh()->daily_messages_used);
    }

    public function test_an_empty_stream_is_an_error_and_saves_nothing(): void
    {
        $user = User::factory()->create();
        $conversation = Conversation::create(['owner_id' => $user->id]);
        Message::create(['conversation_id' => $conversation->id, 'role' => 'user', 'content' => 'Hello']);
        $this->actingAs($user);

        $this->mock(ClaudeService::class, function ($mock): void {
            $mock->shouldReceive('historyFor')->andReturn([]);
            $mock->shouldReceive('streamChat')->once()->andReturn((function () {
                yield from [];
            })());
        });

        $body = $this->post(route('chats.stream', $conversation))->streamedContent();

        $this->assertStringContainsString('The AI returned an empty response. Please try again.', $body);
        $this->assertDatabaseMissing('messages', [
            'conversation_id' => $conversation->id,
            'role' => 'assistant',
        ]);
    }

    public function test_the_daily_limit_stops_the_stream(): void
    {
        config(['services.ai.daily_limit' => 1]);

        $user = User::factory()->create([
            'daily_messages_used' => 1,
            'daily_messages_date' => now()->toDateString(),
        ]);
        $conversation = Conversation::create(['owner_id' => $user->id]);
        Message::create(['conversation_id' => $conversation->id, 'role' => 'user', 'content' => 'Hello']);
        $this->actingAs($user);

        $this->mock(ClaudeService::class)->shouldNotReceive('streamChat');

        $body = $this->post(route('chats.stream', $conversation))->streamedContent();

        $this->assertStringContainsString("You've reached today's message limit (1 per day).", $body);
        $this->assertDatabaseMissing('messages', [
            'conversation_id' => $conversation->id,
            'role' => 'assistant',
        ]);
    }

    public function test_the_stream_route_is_throttled(): void
    {
        $user = User::factory()->create();
        $conversation = Conversation::create(['owner_id' => $user->id]);
        $this->actingAs($user);

        $this->mock(ClaudeService::class, function ($mock): void {
            $mock->shouldReceive('streamChat')->times(10)->andReturnUsing(fn () => (function () {
                yield 'Reply';
            })());
        });

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $conversation->messages()->create(['role' => 'user', 'content' => 'Question']);
            $this->post(route('chats.stream', $conversation))->assertOk()->streamedContent();
        }

        $conversation->messages()->create(['role' => 'user', 'content' => 'One too many']);

        $this->post(route('chats.stream', $conversation))->assertStatus(429);
    }

    public function test_the_stream_does_nothing_when_the_last_message_is_not_from_the_user(): void
    {
        $user = User::factory()->create();
        $conversation = Conversation::create(['owner_id' => $user->id]);
        Message::create(['conversation_id' => $conversation->id, 'role' => 'assistant', 'content' => 'Old reply']);
        $this->actingAs($user);

        $this->mock(ClaudeService::class)->shouldNotReceive('streamChat');

        $body = $this->post(route('chats.stream', $conversation))->streamedContent();

        $this->assertStringContainsString('There is no question to answer.', $body);
        $this->assertSame(1, $conversation->messages()->count());
    }

    public function test_a_user_cannot_stream_another_users_chat(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $conversation = Conversation::create(['owner_id' => $alice->id]);
        Message::create(['conversation_id' => $conversation->id, 'role' => 'user', 'content' => 'Private']);

        $this->actingAs($bob);

        $this->post(route('chats.stream', $conversation))->assertForbidden();

        $this->assertDatabaseMissing('messages', [
            'conversation_id' => $conversation->id,
            'role' => 'assistant',
        ]);
    }

    public function test_a_guest_cannot_stream_another_sessions_chat(): void
    {
        $conversation = Conversation::create(['session_id' => 'another-session']);
        Message::create(['conversation_id' => $conversation->id, 'role' => 'user', 'content' => 'Private']);

        $this->post(route('chats.stream', $conversation))->assertForbidden();

        $this->assertDatabaseMissing('messages', [
            'conversation_id' => $conversation->id,
            'role' => 'assistant',
        ]);
    }
}
