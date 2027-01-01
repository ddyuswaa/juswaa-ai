<?php

namespace App\Http\Controllers;

use App\Exceptions\AiServiceException;
use App\Models\Conversation;
use App\Services\AiUsage;
use App\Services\ChatHistory;
use App\Services\ClaudeService;
use App\Services\ProjectContext;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Streams an AI reply for a conversation as Server-Sent Events.
 *
 * The user message is already saved by Chat::send(). This route only reads the
 * answer. The full answer is saved in one write after the stream ends, so a
 * failure never leaves half a reply in the database.
 */
class ChatStreamController extends Controller
{
    public function __invoke(Request $request, Conversation $conversation, ClaudeService $ai, AiUsage $usage, ChatHistory $history, ProjectContext $projectContext): StreamedResponse
    {
        $user = $request->user();

        if ($user !== null) {
            abort_unless((int) $conversation->owner_id === (int) $user->id, 403);
        } else {
            abort_unless(
                $conversation->owner_id === null
                    && hash_equals((string) $conversation->session_id, (string) $request->session()->getId()),
                403
            );
        }

        if ($usage->hasReachedDailyLimit($user)) {
            return $this->errorStream($usage->dailyLimitMessage());
        }

        $lastMessage = $conversation->messages()->orderByDesc('id')->first();

        if ($lastMessage === null || $lastMessage->role !== 'user') {
            return $this->errorStream('There is no question to answer. Please send your message again.');
        }

        $projectContextPrompt = $projectContext->forConversation($conversation);

        return response()->stream(function () use ($conversation, $ai, $usage, $history, $user, $projectContextPrompt): void {
            $reply = '';

            try {
                foreach ($ai->streamChat($history->build($conversation), $user, $projectContextPrompt) as $chunk) {
                    $reply .= $chunk;
                    $this->sendEvent(['text' => $chunk]);

                    // The browser left: keep nothing, so the chat has no half reply.
                    if (connection_aborted() === 1) {
                        return;
                    }
                }

                if (trim($reply) === '') {
                    throw new AiServiceException('The AI returned an empty response. Please try again.');
                }
            } catch (AiServiceException $exception) {
                $this->sendEvent(['error' => $exception->getMessage()]);

                return;
            } catch (Throwable $exception) {
                report($exception);
                $this->sendEvent(['error' => 'Sorry, your message could not be sent right now. Please try again shortly.']);

                return;
            }

            $conversation->messages()->create([
                'role' => 'assistant',
                'content' => $reply,
            ]);

            $usage->recordMessage($user);

            $this->sendEvent(['done' => true]);
        }, 200, $this->headers());
    }

    /**
     * Send one Server-Sent Event to the browser.
     *
     * @param  array<string, mixed>  $payload
     */
    private function sendEvent(array $payload): void
    {
        echo 'data: '.json_encode($payload, JSON_UNESCAPED_UNICODE)."\n\n";

        if (ob_get_level() > 0) {
            @ob_flush();
        }

        flush();
    }

    /**
     * Send a short stream that only holds a user-safe error message.
     */
    private function errorStream(string $message): StreamedResponse
    {
        return response()->stream(function () use ($message): void {
            $this->sendEvent(['error' => $message]);
        }, 200, $this->headers());
    }

    /**
     * Headers that keep proxies and PHP from buffering the stream.
     *
     * @return array<string, string>
     */
    private function headers(): array
    {
        return [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache, no-transform',
            'Connection' => 'keep-alive',
            'X-Accel-Buffering' => 'no',
        ];
    }
}
