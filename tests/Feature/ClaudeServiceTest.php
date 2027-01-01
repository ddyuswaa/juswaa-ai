<?php


/**
 * Covers claude service test behavior with automated tests.
 */

namespace Tests\Feature;

use App\Exceptions\AiServiceException;
use App\Services\ClaudeService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;
use Tests\TestCase;

class ClaudeServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Sleep::fake();

        config([
            'services.ai.provider' => 'openai-compatible',
            'services.ai.url' => 'https://ai.example.test',
            'services.ai.key' => 'test-key',
            'services.ai.model' => 'test-model',
        ]);

        Http::preventStrayRequests();
    }

    public function test_a_400_returns_a_friendly_error_and_logs_the_status(): void
    {
        Http::fake([
            'ai.example.test/*' => Http::response(['error' => 'bad request detail'], 400),
        ]);

        Log::shouldReceive('error')
            ->once()
            ->withArgs(fn (string $message, array $context = []): bool => ($context['status'] ?? null) === 400);

        $this->expectException(AiServiceException::class);
        $this->expectExceptionMessage('The AI service is temporarily unavailable. Please try again.');

        app(ClaudeService::class)->chat([['role' => 'user', 'content' => 'Hi']]);
    }

    public function test_a_429_returns_a_busy_message_and_logs_the_status(): void
    {
        Http::fake([
            'ai.example.test/*' => Http::response(['error' => 'rate limited'], 429),
        ]);

        Log::shouldReceive('error')
            ->once()
            ->withArgs(fn (string $message, array $context = []): bool => ($context['status'] ?? null) === 429);

        $this->expectException(AiServiceException::class);
        $this->expectExceptionMessage('The AI is busy right now. Please wait a moment and try again.');

        app(ClaudeService::class)->chat([['role' => 'user', 'content' => 'Hi']]);
    }

    public function test_a_500_returns_a_friendly_error_and_logs_the_status(): void
    {
        Http::fake([
            'ai.example.test/*' => Http::response(['error' => 'server exploded'], 500),
        ]);

        Log::shouldReceive('error')
            ->once()
            ->withArgs(fn (string $message, array $context = []): bool => ($context['status'] ?? null) === 500);

        $this->expectException(AiServiceException::class);
        $this->expectExceptionMessage('The AI service is temporarily unavailable. Please try again.');

        app(ClaudeService::class)->chat([['role' => 'user', 'content' => 'Hi']]);
    }

    public function test_a_timeout_returns_a_friendly_error_and_does_not_leak_raw_text(): void
    {
        Http::fake([
            'ai.example.test/*' => fn () => throw new ConnectionException('cURL error 28: Operation timed out'),
        ]);

        Log::shouldReceive('warning')->once();

        try {
            app(ClaudeService::class)->chat([['role' => 'user', 'content' => 'Hi']]);
            $this->fail('Expected AiServiceException was not thrown.');
        } catch (AiServiceException $exception) {
            $this->assertSame('The AI took too long to respond. Please try again.', $exception->getMessage());
            $this->assertStringNotContainsString('cURL', $exception->getMessage());
        }
    }

    public function test_an_empty_reply_returns_a_friendly_error(): void
    {
        Http::fake([
            'ai.example.test/*' => Http::response([
                'choices' => [['message' => ['content' => '   '], 'finish_reason' => 'stop']],
            ]),
        ]);

        Log::shouldReceive('warning')->once();

        $this->expectException(AiServiceException::class);
        $this->expectExceptionMessage('The AI returned an empty response. Please try again.');

        app(ClaudeService::class)->chat([['role' => 'user', 'content' => 'Hi']]);
    }

    public function test_a_cut_off_reply_is_marked_for_the_user(): void
    {
        Http::fake([
            'ai.example.test/*' => Http::response([
                'choices' => [['message' => ['content' => 'Partial answer'], 'finish_reason' => 'length']],
            ]),
        ]);

        $reply = app(ClaudeService::class)->chat([['role' => 'user', 'content' => 'Hi']]);

        $this->assertStringContainsString('Partial answer', $reply);
        $this->assertStringContainsString('The reply was cut off', $reply);
    }

    public function test_a_successful_reply_is_returned(): void
    {
        Http::fake([
            'ai.example.test/*' => Http::response([
                'choices' => [['message' => ['content' => 'Hello there.'], 'finish_reason' => 'stop']],
            ]),
        ]);

        $reply = app(ClaudeService::class)->chat([['role' => 'user', 'content' => 'Hi']]);

        $this->assertSame('Hello there.', $reply);
    }

    public function test_gemini_receives_an_image_as_inline_data_with_the_question(): void
    {
        config([
            'services.ai.provider' => 'gemini',
            'services.ai.url' => 'https://ai.example.test/v1beta',
            'services.ai.model' => 'gemini-test',
        ]);

        Http::fake([
            'ai.example.test/*' => Http::response([
                'candidates' => [['content' => ['parts' => [['text' => 'A cat.']]], 'finishReason' => 'STOP']],
            ]),
        ]);

        $reply = app(ClaudeService::class)->chat([[
            'role' => 'user',
            'content' => [
                ['type' => 'text', 'text' => 'What is in this image?'],
                ['type' => 'image_url', 'image_url' => ['url' => 'data:image/jpeg;base64,Y2F0']],
            ],
        ]]);

        $this->assertSame('A cat.', $reply);
        Http::assertSent(fn ($request): bool => str_ends_with($request->url(), '/models/gemini-test:generateContent')
            && $request->hasHeader('x-goog-api-key', 'test-key')
            && ($request->data()['contents'][0]['parts'][0]['text'] ?? null) === 'What is in this image?'
            && ($request->data()['contents'][0]['parts'][1]['inline_data']['mime_type'] ?? null) === 'image/jpeg'
            && ($request->data()['contents'][0]['parts'][1]['inline_data']['data'] ?? null) === 'Y2F0'
            && isset($request->data()['systemInstruction']['parts'][0]['text']));
    }

    public function test_gemini_receives_extracted_pdf_text_as_user_context(): void
    {
        config([
            'services.ai.provider' => 'gemini',
            'services.ai.url' => 'https://ai.example.test/v1beta',
            'services.ai.model' => 'gemini-test',
        ]);

        Http::fake([
            'ai.example.test/*' => Http::response([
                'candidates' => [['content' => ['parts' => [['text' => 'The code is pineapple.']]], 'finishReason' => 'STOP']],
            ]),
        ]);

        $reply = app(ClaudeService::class)->chat([[
            'role' => 'user',
            'content' => 'What is the code? The attached PDF says pineapple.',
        ]]);

        $this->assertSame('The code is pineapple.', $reply);
        Http::assertSent(fn ($request): bool => str_ends_with($request->url(), '/models/gemini-test:generateContent')
            && str_contains($request->data()['contents'][0]['parts'][0]['text'] ?? '', 'attached PDF says pineapple'));
    }

    public function test_gemini_streams_the_multimodal_request_using_its_sse_endpoint(): void
    {
        config([
            'services.ai.provider' => 'gemini',
            'services.ai.url' => 'https://ai.example.test/v1beta',
            'services.ai.model' => 'gemini-test',
        ]);

        Http::fake([
            'ai.example.test/*' => Http::response("data: {\"candidates\":[{\"content\":{\"parts\":[{\"text\":\"A cat.\"}]}}]}\n\n"),
        ]);

        $chunks = iterator_to_array(app(ClaudeService::class)->streamChat([[
            'role' => 'user',
            'content' => [
                ['type' => 'text', 'text' => 'What is in this image?'],
                ['type' => 'image_url', 'image_url' => ['url' => 'data:image/png;base64,Y2F0']],
            ],
        ]]));

        $this->assertSame(['A cat.'], $chunks);
        Http::assertSent(fn ($request): bool => str_ends_with($request->url(), '/models/gemini-test:streamGenerateContent?alt=sse')
            && ($request->data()['contents'][0]['parts'][1]['inline_data']['mime_type'] ?? null) === 'image/png');
    }
}
