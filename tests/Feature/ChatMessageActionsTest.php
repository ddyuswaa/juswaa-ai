<?php


/**
 * Covers chat message actions test behavior with automated tests.
 */

namespace Tests\Feature;

use App\Livewire\Chat;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ChatMessageActionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_editing_a_message_updates_it_and_removes_later_messages(): void
    {
        $user = User::factory()->create();
        $conversation = Conversation::create(['owner_id' => $user->id]);
        $first = Message::create(['conversation_id' => $conversation->id, 'role' => 'user', 'content' => 'Hi']);
        Message::create(['conversation_id' => $conversation->id, 'role' => 'assistant', 'content' => 'Old reply']);
        Message::create(['conversation_id' => $conversation->id, 'role' => 'user', 'content' => 'Next']);
        Message::create(['conversation_id' => $conversation->id, 'role' => 'assistant', 'content' => 'Old reply 2']);
        $this->actingAs($user);

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->call('startEdit', $first->id)
            ->assertSet('editingMessageId', $first->id)
            ->assertSet('editingContent', 'Hi')
            ->set('editingContent', 'Hello again')
            ->call('saveEdit')
            ->assertHasNoErrors()
            ->assertSet('editingMessageId', null)
            ->assertSet('editingContent', '')
            ->assertDispatched('message-sent');

        $this->assertSame(['Hello again'], $conversation->messages()->orderBy('id')->pluck('content')->all());
    }

    public function test_editing_requires_text_and_keeps_the_messages_when_empty(): void
    {
        $user = User::factory()->create();
        $conversation = Conversation::create(['owner_id' => $user->id]);
        $first = Message::create(['conversation_id' => $conversation->id, 'role' => 'user', 'content' => 'Hi']);
        Message::create(['conversation_id' => $conversation->id, 'role' => 'assistant', 'content' => 'Old reply']);
        $this->actingAs($user);

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->call('startEdit', $first->id)
            ->set('editingContent', '   ')
            ->call('saveEdit')
            ->assertHasErrors('editingContent')
            ->assertSet('editingMessageId', $first->id)
            ->assertNotDispatched('message-sent');

        $this->assertSame(['Hi', 'Old reply'], $conversation->messages()->orderBy('id')->pluck('content')->all());
    }

    public function test_editing_ignores_assistant_messages_and_messages_from_other_chats(): void
    {
        $user = User::factory()->create();
        $conversation = Conversation::create(['owner_id' => $user->id]);
        $assistant = Message::create(['conversation_id' => $conversation->id, 'role' => 'assistant', 'content' => 'Reply']);
        $otherConversation = Conversation::create(['owner_id' => $user->id]);
        $otherMessage = Message::create(['conversation_id' => $otherConversation->id, 'role' => 'user', 'content' => 'Other']);
        $this->actingAs($user);

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->call('startEdit', $assistant->id)
            ->assertSet('editingMessageId', null)
            ->call('startEdit', $otherMessage->id)
            ->assertSet('editingMessageId', null);

        $this->assertSame('Reply', $assistant->fresh()->content);
        $this->assertSame('Other', $otherMessage->fresh()->content);
    }

    public function test_a_user_cannot_edit_or_retry_in_another_users_chat(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $conversation = Conversation::create(['owner_id' => $alice->id]);
        $message = Message::create(['conversation_id' => $conversation->id, 'role' => 'user', 'content' => 'hi']);
        $this->actingAs($bob);

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->assertForbidden();

        $this->assertSame('hi', $message->fresh()->content);
    }

    public function test_retry_reply_dispatches_a_new_stream_only_when_the_last_message_is_unanswered(): void
    {
        $user = User::factory()->create();
        $conversation = Conversation::create(['owner_id' => $user->id]);
        $question = Message::create(['conversation_id' => $conversation->id, 'role' => 'user', 'content' => 'Question']);
        $this->actingAs($user);

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->call('retryReply')
            ->assertDispatched('message-sent');

        Message::create(['conversation_id' => $conversation->id, 'role' => 'assistant', 'content' => 'Answer']);

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->call('retryReply')
            ->assertNotDispatched('message-sent');

        $this->assertSame(2, $conversation->messages()->count());
        $this->assertSame('Question', $question->fresh()->content);
    }

    public function test_the_daily_limit_blocks_saving_an_edit(): void
    {
        config(['services.ai.daily_limit' => 1]);

        $user = User::factory()->create([
            'daily_messages_used' => 1,
            'daily_messages_date' => now()->toDateString(),
        ]);
        $conversation = Conversation::create(['owner_id' => $user->id]);
        $first = Message::create(['conversation_id' => $conversation->id, 'role' => 'user', 'content' => 'Hi']);
        Message::create(['conversation_id' => $conversation->id, 'role' => 'assistant', 'content' => 'Old reply']);
        $this->actingAs($user);

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->call('startEdit', $first->id)
            ->set('editingContent', 'Changed')
            ->call('saveEdit')
            ->assertNotDispatched('message-sent');

        $this->assertSame(['Hi', 'Old reply'], $conversation->messages()->orderBy('id')->pluck('content')->all());
    }
}
