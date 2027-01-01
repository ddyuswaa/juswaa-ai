<?php


/**
 * Covers chat attachment upload test behavior with automated tests.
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

class ChatAttachmentUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_selected_image_shows_a_preview_with_a_remove_button(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $this->actingAs($user);
        $conversation = Conversation::create(['owner_id' => $user->id]);

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->set('attachments', [UploadedFile::fake()->image('photo.png')])
            ->assertSee('Selected image preview')
            ->assertSee('photo.png')
            ->assertSee('PNG image')
            ->assertSee('Remove');
    }

    public function test_selected_document_shows_its_name_type_and_size(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $this->actingAs($user);
        $conversation = Conversation::create(['owner_id' => $user->id]);

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->set('attachments', [UploadedFile::fake()->createWithContent('notes.txt', str_repeat('a', 2048))])
            ->assertSee('notes.txt')
            ->assertSee('TXT file')
            ->assertSee('2 KB')
            ->assertSee('Remove');

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->set('attachments', [UploadedFile::fake()->createWithContent('notes.csv', 'name,score')])
            ->assertSee('notes.csv')
            ->assertSee('CSV file')
            ->assertSee('KB');
    }

    public function test_remove_attachment_clears_the_file_and_its_validation_error(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $this->actingAs($user);
        $conversation = Conversation::create(['owner_id' => $user->id]);

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->set('attachments', [UploadedFile::fake()->createWithContent('notes.docx', 'plain text')])
            ->set('input', 'Look at this')
            ->call('send')
            ->assertHasErrors('attachments.0')
            ->call('removeAttachment', 0)
            ->assertHasNoErrors()
            ->assertSet('attachments', [])
            ->assertDontSee('notes.docx');
    }

    public function test_markdown_csv_and_json_files_are_accepted_and_stored_as_text(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $this->actingAs($user);
        $conversation = Conversation::create(['owner_id' => $user->id]);

        $files = [
            'readme.md' => '# Launch code is pineapple.',
            'scores.csv' => "name,score\nAda,10",
            'config.json' => '{"launch_code":"pineapple"}',
        ];

        foreach ($files as $name => $content) {
            Livewire::test(Chat::class, ['conversation' => $conversation])
                ->set('attachments', [UploadedFile::fake()->createWithContent($name, $content)])
                ->set('input', 'Read this')
                ->call('send')
                ->assertHasNoErrors();

            $message = $conversation->messages()->latest('id')->firstOrFail();
            $this->assertSame($name, $message->attachment_name);
            $this->assertStringContainsString(explode("\n", $content)[0], (string) $message->attachment_text);
            Storage::disk('local')->assertExists($message->image_path);
        }
    }

    public function test_upload_errored_shows_clear_messages_for_file_attachments(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $conversation = Conversation::create(['owner_id' => $user->id]);

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->call('_uploadErrored', 'attachments', json_encode([
                'errors' => ['files.0' => ['The files.0 must be a file of type: jpg, png.']],
            ]), true)
            ->assertHasErrors('attachments')
            ->assertSee('The server rejected the file (HTTP 422). This file type is not supported.');

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->call('_uploadErrored', 'attachments', json_encode([
                'errors' => ['files.0' => ['The files.0 failed to upload.']],
            ]), true)
            ->assertHasErrors('attachments')
            ->assertSee('The file is too large for the server. The maximum size is 5 MB.');

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->call('_uploadErrored', 'attachments', null, true)
            ->assertHasErrors('attachments')
            ->assertSee('The upload failed. Check your connection and try again.');
    }
}
