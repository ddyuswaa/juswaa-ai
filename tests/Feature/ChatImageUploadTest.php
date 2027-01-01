<?php


/**
 * Covers chat image upload test behavior with automated tests.
 */

namespace Tests\Feature;

use App\Livewire\Chat;
use App\Models\Conversation;
use App\Models\User;
use App\Services\ClaudeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ChatImageUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_send_and_view_an_image_in_their_chat(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $this->actingAs($user);
        $conversation = Conversation::create(['owner_id' => $user->id]);

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->set('attachments', [UploadedFile::fake()->image('chart.png')])
            ->call('send')
            ->assertHasNoErrors()
            ->assertSee('Image attached to message');

        $message = $conversation->messages()->firstOrFail();
        $this->assertSame('What is in this image?', $message->content);
        $this->assertSame('chart.png', $message->attachment_name);
        $this->assertNull($message->attachment_text);
        Storage::disk('local')->assertExists($message->image_path);
        $this->assertStringStartsWith('chat-images/'.$conversation->id.'/', $message->image_path);
        $this->get(route('chats.messages.image', [$conversation, $message]))->assertOk();
    }

    public function test_image_is_sent_to_the_ai_with_the_users_question(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $this->actingAs($user);
        $conversation = Conversation::create(['owner_id' => $user->id]);

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->set('attachments', [UploadedFile::fake()->image('photo.jpg')])
            ->set('input', 'What is in this image?')
            ->call('send')
            ->assertHasNoErrors();

        $message = $conversation->messages()->firstOrFail();
        $storedBytes = Storage::disk('local')->get($message->image_path);

        $captured = null;
        $this->mock(ClaudeService::class)
            ->shouldReceive('chat')
            ->once()
            ->withArgs(function (array $history) use (&$captured): bool {
                $captured = $history;

                return true;
            })
            ->andReturn('A test image.');

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->call('getReply')
            ->assertSet('error', null);

        $this->assertNotNull($captured);

        $last = end($captured);
        $content = $last['content'];

        $this->assertIsArray($content);
        $this->assertSame('What is in this image?', $content[0]['text']);
        $this->assertSame('image_url', $content[1]['type']);
        $this->assertStringStartsWith('data:image/jpeg;base64,', $content[1]['image_url']['url']);
        $this->assertSame(
            $storedBytes,
            base64_decode(substr($content[1]['image_url']['url'], strlen('data:image/jpeg;base64,')))
        );
    }

    public function test_chat_rejects_a_fake_image_renamed_to_jpg(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $this->actingAs($user);
        $conversation = Conversation::create(['owner_id' => $user->id]);

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->set('attachments', [UploadedFile::fake()
                ->createWithContent('fake.jpg', 'this is not an image')
                ->mimeType('text/plain')])
            ->call('send')
            ->assertHasErrors('attachments.0');

        $this->assertDatabaseCount('messages', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_chat_rejects_disallowed_and_oversized_attachments(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $this->actingAs($user);
        $conversation = Conversation::create(['owner_id' => $user->id]);

        $invalidFiles = [
            'unsupported file' => UploadedFile::fake()->createWithContent('notes.docx', 'plain text'),
            'gif image' => UploadedFile::fake()->image('animation.gif'),
        ];

        foreach ($invalidFiles as $file) {
            Livewire::test(Chat::class, ['conversation' => $conversation])
                ->set('input', 'Look at this')
                ->set('attachments', [$file])
                ->call('send')
                ->assertHasErrors('attachments.0');
        }

        // Oversized files are rejected by the temporary upload limit before send().
        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->call('_uploadErrored', 'attachments', json_encode([
                'errors' => ['files.0' => ['The files.0 must not be greater than 5120 kilobytes.']],
            ]), true)
            ->assertHasErrors('attachments')
            ->assertSee('This file is too large. The maximum size is 5 MB.');

        $this->assertDatabaseCount('messages', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }
}
