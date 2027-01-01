<?php


/**
 * Covers project test behavior with automated tests.
 */

namespace Tests\Feature;

use App\Livewire\Chat;
use App\Livewire\Projects;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Project;
use App\Models\ProjectFile;
use App\Models\User;
use App\Services\ClaudeService;
use App\Services\ProjectContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ProjectTest extends TestCase
{
    use RefreshDatabase;

    public function test_project_context_is_only_built_for_chats_in_the_owners_project(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $project = Project::create([
            'owner_id' => $alice->id,
            'name' => 'Thesis',
            'instructions' => 'Answer in simple English.',
        ]);
        ProjectFile::create([
            'project_id' => $project->id,
            'name' => 'notes.txt',
            'path' => 'project-files/'.$project->id.'/notes.txt',
            'text' => 'The launch code is pineapple.',
        ]);

        $projectChat = Conversation::create(['owner_id' => $alice->id, 'project_id' => $project->id]);
        $normalChat = Conversation::create(['owner_id' => $alice->id]);
        $guestChat = Conversation::create(['project_id' => $project->id, 'session_id' => 'guest-session']);
        $otherOwnerChat = Conversation::create(['owner_id' => $bob->id, 'project_id' => $project->id]);
        $context = app(ProjectContext::class);

        $prompt = $context->forConversation($projectChat);
        $this->assertNotNull($prompt);
        $this->assertStringContainsString('Thesis', $prompt);
        $this->assertStringContainsString('Answer in simple English.', $prompt);
        $this->assertStringContainsString('<document name="notes.txt">', $prompt);
        $this->assertStringContainsString('The launch code is pineapple.', $prompt);

        $this->assertNull($context->forConversation($normalChat));
        $this->assertNull($context->forConversation($guestChat));
        $this->assertNull($context->forConversation($otherOwnerChat));
        $this->assertNull($context->forConversation(null));
        $this->assertNull($context->forConversation(new Conversation));
    }

    public function test_project_context_limits_file_text_and_file_count(): void
    {
        $alice = User::factory()->create();
        $project = Project::create(['owner_id' => $alice->id, 'name' => 'Big project']);

        for ($i = 1; $i <= 12; $i++) {
            ProjectFile::create([
                'project_id' => $project->id,
                'name' => "file{$i}.txt",
                'path' => 'project-files/'.$project->id."/file{$i}.txt",
                'text' => "text of file {$i} ".str_repeat('A', 3000),
            ]);
        }

        $conversation = Conversation::create(['owner_id' => $alice->id, 'project_id' => $project->id]);
        $prompt = (string) app(ProjectContext::class)->forConversation($conversation);

        $this->assertStringContainsString('file1.txt', $prompt);
        $this->assertStringNotContainsString('file11.txt', $prompt);
        $this->assertStringContainsString('project reference limit was reached', $prompt);

        $filesPart = substr($prompt, (int) strpos($prompt, '<project_files>'));
        $this->assertLessThanOrEqual(
            ProjectContext::MAX_FILE_CHARS + 500,
            mb_strlen(strip_tags($filesPart))
        );
    }

    public function test_project_instructions_are_capped(): void
    {
        $alice = User::factory()->create();
        $project = Project::create([
            'owner_id' => $alice->id,
            'name' => 'Long rules',
            'instructions' => str_repeat('B', 5000),
        ]);
        $conversation = Conversation::create(['owner_id' => $alice->id, 'project_id' => $project->id]);

        $prompt = (string) app(ProjectContext::class)->forConversation($conversation);

        $this->assertStringNotContainsString(str_repeat('B', ProjectContext::MAX_INSTRUCTIONS_CHARS + 1), $prompt);
    }

    public function test_owner_can_create_edit_upload_group_and_delete_a_project(): void
    {
        Storage::fake('local');
        $alice = User::factory()->create();
        $this->actingAs($alice);
        $conversation = Conversation::create(['owner_id' => $alice->id, 'title' => 'Thesis chat']);

        $component = Livewire::test(Projects::class)
            ->set('createName', 'Thesis')
            ->call('create')
            ->assertHasNoErrors();

        $project = Project::firstOrFail();
        $this->assertSame($alice->id, $project->owner_id);
        $this->assertSame('Thesis', $project->name);

        $component
            ->assertSet('editingId', $project->id)
            ->set('editingName', 'Thesis 2026')
            ->set('editingInstructions', 'Use simple English.')
            ->call('save', $project->id)
            ->assertHasNoErrors();

        $project->refresh();
        $this->assertSame('Thesis 2026', $project->name);
        $this->assertSame('Use simple English.', $project->instructions);

        $component
            ->set('files', [
                UploadedFile::fake()->createWithContent('notes.txt', 'The launch code is pineapple.'),
                UploadedFile::fake()->createWithContent('config.json', '{"launch_code":"pineapple"}'),
            ])
            ->call('uploadFiles', $project->id)
            ->assertHasNoErrors();

        $this->assertSame(2, $project->files()->count());

        foreach ($project->files as $file) {
            Storage::disk('local')->assertExists($file->path);
            $this->assertStringStartsWith('project-files/'.$project->id.'/', $file->path);
        }

        $this->assertStringContainsString('pineapple', (string) $project->files()->first()->text);

        $component->set('addChatId', $conversation->id)->call('addChat', $project->id);
        $this->assertSame($project->id, $conversation->fresh()->project_id);

        $component->call('removeChat', $project->id, $conversation->id);
        $this->assertNull($conversation->fresh()->project_id);

        $file = $project->files()->firstOrFail();
        $component->call('removeFile', $project->id, $file->id);
        $this->assertDatabaseMissing('project_files', ['id' => $file->id]);
        Storage::disk('local')->assertMissing($file->path);

        $component->call('addChat', $project->id, $conversation->id);
        $component->call('delete', $project->id);

        $this->assertDatabaseMissing('projects', ['id' => $project->id]);
        $this->assertNull($conversation->fresh()->project_id);
        $this->assertDatabaseHas('conversations', ['id' => $conversation->id]);
    }

    public function test_another_user_cannot_manage_a_project_or_its_chats(): void
    {
        Storage::fake('local');
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $project = Project::create(['owner_id' => $alice->id, 'name' => 'Private project', 'instructions' => 'Secret']);
        $file = ProjectFile::create([
            'project_id' => $project->id,
            'name' => 'secret.txt',
            'path' => 'project-files/'.$project->id.'/secret.txt',
            'text' => 'secret text',
        ]);
        $aliceChat = Conversation::create(['owner_id' => $alice->id, 'title' => 'Alice chat']);
        $bobChat = Conversation::create(['owner_id' => $bob->id, 'title' => 'Bob chat']);
        $this->actingAs($bob);

        Livewire::test(Projects::class)->call('select', $project->id)->assertForbidden();
        Livewire::test(Projects::class)->call('save', $project->id)->assertForbidden();
        Livewire::test(Projects::class)->call('delete', $project->id)->assertForbidden();
        Livewire::test(Projects::class)->call('uploadFiles', $project->id)->assertForbidden();
        Livewire::test(Projects::class)->call('removeFile', $project->id, $file->id)->assertForbidden();
        Livewire::test(Projects::class)->call('addChat', $project->id, $bobChat->id)->assertForbidden();

        $aliceProjectChat = Conversation::create(['owner_id' => $alice->id, 'project_id' => $project->id]);
        Livewire::test(Projects::class)->call('removeChat', $project->id, $aliceProjectChat->id)->assertForbidden();

        $this->actingAs($bob)->post(route('projects.chats.store', $project))->assertForbidden();

        $this->assertDatabaseHas('projects', ['id' => $project->id, 'name' => 'Private project']);
        $this->assertSame('Secret', $project->fresh()->instructions);
        $this->assertSame(1, $project->fresh()->files()->count());
        $this->assertSame($project->id, $aliceProjectChat->fresh()->project_id);
    }

    public function test_project_file_upload_checks_type_count_and_requires_a_readable_file(): void
    {
        Storage::fake('local');
        $alice = User::factory()->create();
        $this->actingAs($alice);
        $project = Project::create(['owner_id' => $alice->id, 'name' => 'Files']);

        Livewire::test(Projects::class)
            ->set('files', [UploadedFile::fake()->createWithContent('notes.docx', 'not allowed')])
            ->call('uploadFiles', $project->id)
            ->assertHasErrors('files.0');

        $this->assertSame(0, $project->files()->count());

        for ($i = 0; $i < Projects::MAX_FILES; $i++) {
            ProjectFile::create([
                'project_id' => $project->id,
                'name' => "file{$i}.txt",
                'path' => 'project-files/'.$project->id."/file{$i}.txt",
                'text' => 'text',
            ]);
        }

        Livewire::test(Projects::class)
            ->set('files', [UploadedFile::fake()->createWithContent('extra.txt', 'one more')])
            ->call('uploadFiles', $project->id)
            ->assertHasErrors('files');

        $this->assertSame(Projects::MAX_FILES, $project->files()->count());
    }

    public function test_chat_replies_only_receive_project_context_for_project_chats(): void
    {
        $alice = User::factory()->create();
        $project = Project::create(['owner_id' => $alice->id, 'name' => 'Thesis', 'instructions' => 'Use simple English.']);
        $projectChat = Conversation::create(['owner_id' => $alice->id, 'project_id' => $project->id]);
        Message::create(['conversation_id' => $projectChat->id, 'role' => 'user', 'content' => 'Hello']);
        $normalChat = Conversation::create(['owner_id' => $alice->id]);
        Message::create(['conversation_id' => $normalChat->id, 'role' => 'user', 'content' => 'Hello']);
        $this->actingAs($alice);

        $capturedProjectContext = 'not set';
        $this->mock(ClaudeService::class)
            ->shouldReceive('chat')
            ->once()
            ->withArgs(function (array $history, ?User $user, ?string $context) use (&$capturedProjectContext): bool {
                $capturedProjectContext = $context;

                return true;
            })
            ->andReturn('Reply.');

        Livewire::test(Chat::class, ['conversation' => $projectChat])
            ->call('getReply')
            ->assertSet('error', null);

        $this->assertNotNull($capturedProjectContext);
        $this->assertStringContainsString('Use simple English.', $capturedProjectContext);
        $this->assertStringContainsString('Thesis', $capturedProjectContext);

        $capturedNormalContext = 'not set';
        $this->mock(ClaudeService::class)
            ->shouldReceive('chat')
            ->once()
            ->withArgs(function (array $history, ?User $user, ?string $context) use (&$capturedNormalContext): bool {
                $capturedNormalContext = $context;

                return true;
            })
            ->andReturn('Reply.');

        Livewire::test(Chat::class, ['conversation' => $normalChat])
            ->call('getReply')
            ->assertSet('error', null);

        $this->assertNull($capturedNormalContext);
    }

    public function test_streaming_reply_receives_project_context(): void
    {
        $alice = User::factory()->create();
        $project = Project::create(['owner_id' => $alice->id, 'name' => 'Thesis', 'instructions' => 'Use simple English.']);
        ProjectFile::create([
            'project_id' => $project->id,
            'name' => 'notes.txt',
            'path' => 'project-files/'.$project->id.'/notes.txt',
            'text' => 'The launch code is pineapple.',
        ]);
        $conversation = Conversation::create(['owner_id' => $alice->id, 'project_id' => $project->id]);
        Message::create(['conversation_id' => $conversation->id, 'role' => 'user', 'content' => 'Hello']);
        $this->actingAs($alice);

        $captured = null;
        $this->mock(ClaudeService::class, function ($mock) use (&$captured): void {
            $mock->shouldReceive('streamChat')
                ->once()
                ->withArgs(function (array $history, ?User $user, ?string $context) use (&$captured): bool {
                    $captured = $context;

                    return true;
                })
                ->andReturn((function () {
                    yield 'Reply';
                })());
        });

        $body = $this->post(route('chats.stream', $conversation))->streamedContent();

        $this->assertStringContainsString('"done":true', $body);
        $this->assertStringContainsString('Use simple English.', (string) $captured);
        $this->assertStringContainsString('The launch code is pineapple.', (string) $captured);
    }

    public function test_owner_can_start_a_new_chat_in_a_project(): void
    {
        $alice = User::factory()->create();
        $project = Project::create(['owner_id' => $alice->id, 'name' => 'Thesis']);
        $this->actingAs($alice);

        $response = $this->post(route('projects.chats.store', $project));

        $conversation = Conversation::latest('id')->firstOrFail();

        $response->assertRedirect(route('chats.show', $conversation));
        $this->assertSame($alice->id, $conversation->owner_id);
        $this->assertSame($project->id, $conversation->project_id);
    }
}
