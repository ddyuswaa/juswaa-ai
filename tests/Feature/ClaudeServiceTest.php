<?php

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
}
