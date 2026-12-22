<?php

namespace Tests\Feature;

use App\Livewire\Chat;
use App\Models\Conversation;
use App\Models\User;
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
            ->set('image', UploadedFile::fake()->image('chart.png'))
            ->call('send')
            ->assertHasNoErrors()
            ->assertSee('Image attached to message');

        $message = $conversation->messages()->firstOrFail();
        $this->assertSame('What is in this image?', $message->content);
        Storage::disk('local')->assertExists($message->image_path);
        $this->get(route('chats.messages.image', [$conversation, $message]))->assertOk();
    }

    public function test_chat_rejects_non_image_uploads(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $conversation = Conversation::create(['owner_id' => $user->id]);

        Livewire::test(Chat::class, ['conversation' => $conversation])
            ->set('image', UploadedFile::fake()->create('notes.txt', 10, 'text/plain'))
            ->call('send')
            ->assertHasErrors('image');

        $this->assertDatabaseCount('messages', 0);
    }
}
