<?php


/**
 * Covers chat multiple attachments test behavior with automated tests.
 */

namespace Tests\Feature;

use App\Livewire\Chat;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\MessageAttachment;
use App\Models\User;
use App\Services\ChatHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ChatMultipleAttachmentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_message_can_hold_five_attachments_and_all_reach_the_ai(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $this->actingAs($user);
        $conversation = Conversation::create(['owner_id' => $user->id]);

        $files = [
            UploadedFile::fake()->image('one.png'),
            UploadedFile::fake()->image('two.jpg'),
            UploadedFile::fake()->createWithContent('notes.txt', 'The launch code is pineapple.'),
            UploadedFile::fake()->createWithContent('config.json', '{"launch_code":"pineapple"}'),
            UploadedFile::fake()->createWithContent('scores.csv', "name,score\nAda,10"),
        ];

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->set('attachments', $files)
            ->set('input', 'Use all of these')
            ->call('send')
            ->assertHasNoErrors()
            ->assertSee('notes.txt')
            ->assertSet('attachments', []);

        $message = $conversation->messages()->firstOrFail();

        $this->assertSame('Use all of these', $message->content);
        $this->assertSame(5, $message->attachments()->count());
        $this->assertSame('one.png', $message->attachment_name);

        foreach ($message->attachments as $attachment) {
            Storage::disk('local')->assertExists($attachment->path);
            $this->assertStringStartsWith('chat-images/'.$conversation->id.'/', $attachment->path);
        }

        $history = app(ChatHistory::class)->build($conversation);
        $content = end($history)['content'];

        $this->assertIsArray($content);
        $this->assertStringStartsWith('Use all of these', $content[0]['text']);
        $this->assertSame('image_url', $content[1]['type']);
        $this->assertSame('image_url', $content[2]['type']);
        $this->assertStringContainsString('<document name="notes.txt">', $content[0]['text']);
        $this->assertStringContainsString('The launch code is pineapple.', $content[0]['text']);
        $this->assertStringContainsString('<document name="config.json">', $content[0]['text']);
        $this->assertStringContainsString('<document name="scores.csv">', $content[0]['text']);
    }

    public function test_six_attachments_are_rejected_and_nothing_is_saved(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $this->actingAs($user);
        $conversation = Conversation::create(['owner_id' => $user->id]);

        $files = [];

        for ($i = 1; $i <= 6; $i++) {
            $files[] = UploadedFile::fake()->createWithContent("file{$i}.txt", "text {$i}");
        }

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->set('attachments', $files)
            ->set('input', 'Too many files')
            ->call('send')
            ->assertHasErrors('attachments');

        $this->assertDatabaseCount('messages', 0);
        $this->assertDatabaseCount('message_attachments', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_an_oversized_file_in_a_multiple_upload_shows_a_clear_error(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $conversation = Conversation::create(['owner_id' => $user->id]);

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->call('_uploadErrored', 'attachments', json_encode([
                'errors' => ['files.0' => ['The files.0 failed to upload.']],
            ]), true)
            ->assertHasErrors('attachments')
            ->assertSee('The file is too large for the server. The maximum size is 5 MB.');

        $this->assertDatabaseCount('messages', 0);
    }

    public function test_removing_one_attachment_keeps_the_others(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $this->actingAs($user);
        $conversation = Conversation::create(['owner_id' => $user->id]);

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->set('attachments', [
                UploadedFile::fake()->createWithContent('first.txt', 'one'),
                UploadedFile::fake()->createWithContent('second.txt', 'two'),
                UploadedFile::fake()->createWithContent('third.txt', 'three'),
            ])
            ->call('removeAttachment', 1)
            ->assertSee('first.txt')
            ->assertDontSee('second.txt')
            ->assertSee('third.txt');

        $component = Livewire::test(Chat::class, ['conversation' => $conversation])
            ->set('attachments', [
                UploadedFile::fake()->createWithContent('first.txt', 'one'),
                UploadedFile::fake()->createWithContent('second.txt', 'two'),
            ])
            ->call('removeAttachment', 0);

        $this->assertCount(1, $component->get('attachments'));
    }

    public function test_each_attachment_has_its_own_private_route(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $conversation = Conversation::create(['owner_id' => $owner->id]);

        $firstPath = 'chat-images/'.$conversation->id.'/first.txt';
        $secondPath = 'chat-images/'.$conversation->id.'/second.txt';
        Storage::disk('local')->put($firstPath, 'one');
        Storage::disk('local')->put($secondPath, 'two');

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'role' => 'user',
            'content' => 'Files',
            'image_path' => $firstPath,
            'attachment_name' => 'first.txt',
        ]);

        $first = MessageAttachment::create(['message_id' => $message->id, 'path' => $firstPath, 'name' => 'first.txt', 'text' => 'one']);
        $second = MessageAttachment::create(['message_id' => $message->id, 'path' => $secondPath, 'name' => 'second.txt', 'text' => 'two']);

        $this->actingAs($owner)
            ->get(route('chats.messages.image', [$conversation, $message, $second]))
            ->assertOk();

        $this->actingAs($otherUser)
            ->get(route('chats.messages.image', [$conversation, $message, $first]))
            ->assertForbidden();

        $otherMessage = Message::create([
            'conversation_id' => $conversation->id,
            'role' => 'user',
            'content' => 'Other',
        ]);

        $this->actingAs($owner)
            ->get(route('chats.messages.image', [$conversation, $otherMessage, $first]))
            ->assertNotFound();
    }

    public function test_old_messages_without_attachment_rows_still_show_their_file(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $conversation = Conversation::create(['owner_id' => $user->id]);

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'role' => 'user',
            'content' => 'Old file',
            'image_path' => 'chat-images/'.$conversation->id.'/old.txt',
            'attachment_name' => 'old.txt',
            'attachment_text' => 'old text',
        ]);

        $items = $message->attachmentItems();

        $this->assertCount(1, $items);
        $this->assertSame('old.txt', $items->first()->name);
        $this->assertTrue($items->first()->isDocument());
    }
}
