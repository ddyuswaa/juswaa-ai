<?php

namespace Tests\Feature;

use App\Livewire\Settings\CustomInstructions;
use App\Models\User;
use App\Services\ClaudeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class CustomInstructionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_custom_instructions_are_saved_to_the_authenticated_user(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        Livewire::test(CustomInstructions::class)
            ->set('tone', 'professional')
            ->set('language', 'Filipino')
            ->set('rules', 'Use short paragraphs.')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('instructions-saved');

        $this->assertSame('professional', $user->fresh()->ai_tone);
        $this->assertSame('Filipino', $user->fresh()->ai_language);
        $this->assertSame('Use short paragraphs.', $user->fresh()->ai_rules);
    }

    public function test_guests_cannot_open_custom_instructions(): void
    {
        $this->get(route('settings.custom-instructions'))
            ->assertRedirect(route('login'));
    }

    public function test_chat_service_sends_saved_custom_instructions_in_the_system_prompt(): void
    {
        config([
            'services.ai.url' => 'https://ai.example.test',
            'services.ai.key' => 'test-key',
            'services.ai.model' => 'test-model',
        ]);

        Http::fake([
            '*' => Http::response(['choices' => [['message' => ['content' => 'Hello.']]]]),
        ]);

        $user = User::factory()->create([
            'ai_tone' => 'concise',
            'ai_language' => 'Spanish',
            'ai_rules' => 'Use bullet points.',
        ]);

        app(ClaudeService::class)->chat([['role' => 'user', 'content' => 'Hi']], $user);

        Http::assertSent(function ($request): bool {
            $systemPrompt = $request->data()['messages'][0]['content'];

            return str_contains($systemPrompt, 'Tone: concise.')
                && str_contains($systemPrompt, 'Language: Spanish.')
                && str_contains($systemPrompt, 'Use bullet points.');
        });
    }
}
