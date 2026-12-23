<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * Turns a conversation into the message list sent to the AI.
 */
class ChatHistory
{
    /**
     * The newest messages of a chat, starting with a user message. Older
     * messages are dropped first, so the list never starts with an assistant
     * reply.
     *
     * @return array<int, array{role: string, content: string|array<int, array<string, mixed>>}>
     */
    public function build(Conversation $conversation, int $limit = 30): array
    {
        /** @var Collection<int, Message> $messages */
        $messages = $conversation->messages()
            ->orderByDesc('id')
            ->limit($limit)
            ->get(['role', 'content', 'image_path'])
            ->reverse()
            ->values();

        while ($messages->isNotEmpty() && $messages->first()->role !== 'user') {
            $messages->shift();
        }

        return $messages
            ->map(function (Message $message): array {
                $content = [['type' => 'text', 'text' => $message->content]];

                if ($message->image_path !== null && Storage::disk('local')->exists($message->image_path)) {
                    $mimeType = Storage::disk('local')->mimeType($message->image_path) ?: 'image/jpeg';
                    $imageData = base64_encode(Storage::disk('local')->get($message->image_path));
                    $content[] = ['type' => 'image_url', 'image_url' => ['url' => "data:{$mimeType};base64,{$imageData}"]];
                }

                return [
                    'role' => $message->role,
                    'content' => count($content) === 1 ? $message->content : $content,
                ];
            })
            ->all();
    }
}
