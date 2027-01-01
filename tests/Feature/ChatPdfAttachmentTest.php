<?php


/**
 * Covers chat pdf attachment test behavior with automated tests.
 */

namespace Tests\Feature;

use App\Livewire\Chat;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Services\ClaudeService;
use App\Services\PdfTextExtractor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ChatPdfAttachmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_send_a_pdf_and_its_text_is_sent_to_the_ai(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $this->actingAs($user);
        $conversation = Conversation::create(['owner_id' => $user->id]);

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->set('attachments', [UploadedFile::fake()->createWithContent(
                'notes.pdf',
                $this->makePdf('The launch code is pineapple.')
            )])
            ->set('input', 'What is the launch code?')
            ->call('send')
            ->assertHasNoErrors()
            ->assertSee('notes.pdf');

        $message = $conversation->messages()->firstOrFail();
        $this->assertSame('What is the launch code?', $message->content);
        $this->assertSame('notes.pdf', $message->attachment_name);
        $this->assertStringContainsString('The launch code is pineapple.', $message->attachment_text);
        $this->assertTrue($message->isPdfAttachment());
        Storage::disk('local')->assertExists($message->image_path);
        $this->assertStringStartsWith('chat-images/'.$conversation->id.'/', $message->image_path);
        $this->get(route('chats.messages.image', [$conversation, $message]))->assertOk();

        $captured = null;
        $this->mock(ClaudeService::class)
            ->shouldReceive('chat')
            ->once()
            ->withArgs(function (array $history) use (&$captured): bool {
                $captured = $history;

                return true;
            })
            ->andReturn('The launch code is pineapple.');

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->call('getReply')
            ->assertSet('error', null);

        $this->assertNotNull($captured);

        $last = end($captured);
        $this->assertIsString($last['content']);
        $this->assertStringContainsString('What is the launch code?', $last['content']);
        $this->assertStringContainsString('<document name="notes.pdf">', $last['content']);
        $this->assertStringContainsString('The launch code is pineapple.', $last['content']);
        $this->assertStringNotContainsString('image_url', json_encode($last) ?: '');
    }

    public function test_pdf_text_stays_in_context_for_follow_up_questions(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $this->actingAs($user);
        $conversation = Conversation::create(['owner_id' => $user->id]);

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->set('attachments', [UploadedFile::fake()->createWithContent(
                'notes.pdf',
                $this->makePdf('The launch code is pineapple.')
            )])
            ->set('input', 'What is the launch code?')
            ->call('send')
            ->assertHasNoErrors();

        $conversation->messages()->create([
            'role' => 'assistant',
            'content' => 'The launch code is pineapple.',
        ]);

        $captured = null;
        $this->mock(ClaudeService::class)
            ->shouldReceive('chat')
            ->once()
            ->withArgs(function (array $history) use (&$captured): bool {
                $captured = $history;

                return true;
            })
            ->andReturn('It is still pineapple.');

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->set('input', 'Repeat the code.')
            ->call('send')
            ->call('getReply')
            ->assertSet('error', null);

        $this->assertNotNull($captured);
        $this->assertCount(3, $captured);

        $last = end($captured);
        $this->assertSame('Repeat the code.', $last['content']);

        $pdfMessage = $captured[0];
        $this->assertStringContainsString('<document name="notes.pdf">', $pdfMessage['content']);
        $this->assertStringContainsString('The launch code is pineapple.', $pdfMessage['content']);
    }

    public function test_user_can_attach_a_text_file_and_its_contents_are_sent_to_the_ai(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $this->actingAs($user);
        $conversation = Conversation::create(['owner_id' => $user->id]);

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->set('attachments', [UploadedFile::fake()->createWithContent('notes.txt', 'The launch code is pineapple.')])
            ->set('input', 'What is the launch code?')
            ->call('send')
            ->assertHasNoErrors()
            ->assertSee('notes.txt');

        $message = $conversation->messages()->firstOrFail();
        $this->assertSame('The launch code is pineapple.', $message->attachment_text);
        Storage::disk('local')->assertExists($message->image_path);

        $captured = null;
        $this->mock(ClaudeService::class)
            ->shouldReceive('chat')
            ->once()
            ->withArgs(function (array $history) use (&$captured): bool {
                $captured = $history;

                return true;
            })
            ->andReturn('The launch code is pineapple.');

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->call('getReply')
            ->assertSet('error', null);

        $this->assertNotNull($captured);
        $this->assertStringContainsString('<document name="notes.txt">', $captured[0]['content']);
        $this->assertStringContainsString('The launch code is pineapple.', $captured[0]['content']);
    }

    public function test_pdf_with_no_readable_text_is_rejected(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $this->actingAs($user);
        $conversation = Conversation::create(['owner_id' => $user->id]);

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->set('attachments', [UploadedFile::fake()->createWithContent('scan.pdf', $this->makePdf(''))])
            ->set('input', 'Read this')
            ->call('send')
            ->assertHasErrors('attachments');

        $this->assertDatabaseCount('messages', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_broken_pdf_is_rejected(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $this->actingAs($user);
        $conversation = Conversation::create(['owner_id' => $user->id]);

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->set('attachments', [UploadedFile::fake()->createWithContent('broken.pdf', '%PDF-1.4 this is broken')])
            ->set('input', 'Read this')
            ->call('send')
            ->assertHasErrors('attachments');

        $this->assertDatabaseCount('messages', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_pdf_text_is_limited_to_20000_characters(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $this->actingAs($user);
        $conversation = Conversation::create(['owner_id' => $user->id]);

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->set('attachments', [UploadedFile::fake()->createWithContent(
                'long.pdf',
                $this->makePdf(str_repeat('A', 21000))
            )])
            ->set('input', 'Summarize this')
            ->call('send')
            ->assertHasNoErrors();

        $message = $conversation->messages()->firstOrFail();
        $this->assertSame(PdfTextExtractor::MAX_TEXT_LENGTH, mb_strlen($message->attachment_text));
        $this->assertStringContainsString('cut because it is too long', $message->attachment_text);
    }

    public function test_another_user_cannot_download_the_pdf(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $conversation = Conversation::create(['owner_id' => $owner->id]);

        $path = 'chat-images/'.$conversation->id.'/document.pdf';
        Storage::disk('local')->put($path, $this->makePdf('Private text.'));

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'role' => 'user',
            'content' => 'Read this',
            'image_path' => $path,
            'attachment_name' => 'document.pdf',
            'attachment_text' => 'Private text.',
        ]);

        $this->actingAs($otherUser)
            ->get(route('chats.messages.image', [$conversation, $message]))
            ->assertForbidden();

        $this->actingAs($owner)
            ->get(route('chats.messages.image', [$conversation, $message]))
            ->assertOk();
    }

    private function makePdf(string $text): string
    {
        $stream = $text === ''
            ? 'BT ET'
            : 'BT /F1 18 Tf 72 720 Td ('.addcslashes($text, '()\\').') Tj ET';

        $objects = [
            "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n",
            "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n",
            "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>\nendobj\n",
            "4 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n",
            "5 0 obj\n<< /Length ".strlen($stream)." >>\nstream\n{$stream}\nendstream\nendobj\n",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];

        foreach ($objects as $object) {
            $offsets[] = strlen($pdf);
            $pdf .= $object;
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 6\n0000000000 65535 f \n";

        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        $pdf .= "trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";

        return $pdf;
    }
}
