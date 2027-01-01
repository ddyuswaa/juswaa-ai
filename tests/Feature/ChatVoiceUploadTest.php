<?php


/**
 * Covers chat voice upload test behavior with automated tests.
 */

namespace Tests\Feature;

use App\Livewire\Chat;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ChatVoiceUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_voice_message_accepts_webm_and_safari_mp4_audio_and_stores_privately(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $this->actingAs($user);
        $conversation = Conversation::create(['owner_id' => $user->id]);

        $formats = [
            ['voice.webm', 'video/webm', 'webm'],
            ['voice-safari.m4a', 'audio/mp4', 'm4a'],
            ['voice-mkv.webm', 'video/x-matroska', 'webm'],
        ];

        foreach ($formats as [$filename, $mime, $expectedExt]) {
            Livewire::test(Chat::class, ['conversation' => $conversation])
                ->set('voiceAttachment', UploadedFile::fake()->create($filename, 25, $mime))
                ->call('sendVoiceMessage')
                ->assertHasNoErrors();

            $message = $conversation->messages()->latest('id')->firstOrFail();
            $this->assertSame('Voice message', $message->content);
            $this->assertStringEndsWith('.'.$expectedExt, (string) $message->attachment_name);
            $this->assertStringStartsWith('chat-audio/'.$conversation->id.'/', (string) $message->image_path);
            $this->assertTrue($message->isAudioAttachment());
            Storage::disk('local')->assertExists($message->image_path);
            $this->get(route('chats.messages.image', [$conversation, $message]))->assertOk();
        }
    }

    public function test_voice_message_rejects_disallowed_mime_type_and_oversized_files(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $this->actingAs($user);
        $conversation = Conversation::create(['owner_id' => $user->id]);

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->set('voiceAttachment', UploadedFile::fake()->createWithContent('fake.webm', 'not audio')->mimeType('text/plain'))
            ->call('sendVoiceMessage')
            ->assertHasErrors('voiceAttachment');

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->set('voiceAttachment', UploadedFile::fake()->create('huge.webm', 6000, 'audio/webm'))
            ->call('sendVoiceMessage')
            ->assertHasErrors('voiceAttachment');

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->set('voiceAttachment', UploadedFile::fake()->create('empty.webm', 0, 'audio/webm'))
            ->call('sendVoiceMessage')
            ->assertHasErrors('voiceAttachment');

        $this->assertDatabaseCount('messages', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_upload_errored_surfaces_specific_messages_for_voice_and_attachments(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $conversation = Conversation::create(['owner_id' => $user->id]);

        $phpLimit = ini_get('upload_max_filesize') ?: '2M';

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->call('_uploadErrored', 'voiceAttachment', json_encode([
                'errors' => ['files.0' => ['The files.0 failed to upload.']],
            ]), false)
            ->assertHasErrors('voiceAttachment')
            ->assertSee("PHP upload_max_filesize is {$phpLimit}");

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->call('_uploadErrored', 'attachments', json_encode([
                'errors' => ['files.0' => ['The files.0 must not be greater than 12288 kilobytes.']],
            ]), false)
            ->assertHasErrors('attachments')
            ->assertSee('HTTP 422')
            ->assertSee('This file is too large. The maximum size is 5 MB.');

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->call('_uploadErrored', 'voiceAttachment', json_encode([
                'errors' => ['files.0' => ['The files.0 must be a file of type: audio/webm, video/webm.']],
            ]), false)
            ->assertHasErrors('voiceAttachment')
            ->assertSee('voiceAttachment (HTTP 422)')
            ->assertSee('audio format is not supported');

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->call('_uploadErrored', 'voiceAttachment', null, false)
            ->assertHasErrors('voiceAttachment')
            ->assertSee('The upload failed before validation');
    }

    public function test_another_user_cannot_send_or_access_another_users_voice_message(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $conversation = Conversation::create(['owner_id' => $owner->id]);

        $this->actingAs($owner);

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->set('voiceAttachment', UploadedFile::fake()->create('voice.webm', 25, 'audio/webm'))
            ->call('sendVoiceMessage')
            ->assertHasNoErrors();

        $message = $conversation->messages()->firstOrFail();

        $this->actingAs($otherUser);

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->assertForbidden();

        $this->get(route('chats.messages.image', [$conversation, $message]))
            ->assertForbidden();
    }
}
