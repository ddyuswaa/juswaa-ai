<?php


/**
 * Covers chat settings test behavior with automated tests.
 */

namespace Tests\Feature;

use App\Livewire\ChatSettings;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ChatSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_opening_the_modal_loads_settings_and_lists_only_supported_languages(): void
    {
        $user = User::factory()->create([
            'ai_tone' => 'concise',
            'ai_language' => 'Korean',
            'ai_rules' => 'Use short replies.',
            'theme' => 'forest',
        ]);
        $this->actingAs($user);

        Livewire::test(ChatSettings::class)
            ->assertSet('open', false)
            ->dispatch('open-chat-settings')
            ->assertSet('open', true)
            ->assertDispatched('chat-settings-opened')
            ->assertSet('tab', 'ai')
            ->assertSet('tone', 'concise')
            ->assertSet('language', 'Korean')
            ->assertSet('rules', 'Use short replies.')
            ->assertSet('theme', 'forest')
            ->assertSee('Search languages')
            ->assertSee('English')
            ->assertSee('Filipino')
            ->assertSee('Korean');
    }

    public function test_saving_ai_replies_keeps_validation_and_updates_the_user(): void
    {
        $user = User::factory()->create(['ai_tone' => 'friendly', 'ai_language' => 'English']);
        $this->actingAs($user);

        Livewire::test(ChatSettings::class)
            ->dispatch('open-chat-settings')
            ->set('tone', 'neon')
            ->set('language', 'Spanish')
            ->set('rules', str_repeat('a', 1001))
            ->call('saveAi')
            ->assertHasErrors(['tone', 'language', 'rules']);

        $this->assertSame('friendly', $user->fresh()->ai_tone);
        $this->assertSame('English', $user->fresh()->ai_language);

        Livewire::test(ChatSettings::class)
            ->dispatch('open-chat-settings')
            ->set('tone', 'professional')
            ->set('language', 'Filipino')
            ->set('rules', '  Use simple English.  ')
            ->call('saveAi')
            ->assertHasNoErrors()
            ->assertSet('rules', 'Use simple English.')
            ->assertDispatched('chat-settings-saved')
            ->assertSee('Saved. Your next reply uses these settings.');

        $fresh = $user->fresh();
        $this->assertSame('professional', $fresh->ai_tone);
        $this->assertSame('Filipino', $fresh->ai_language);
        $this->assertSame('Use simple English.', $fresh->ai_rules);
    }

    public function test_saving_the_theme_validates_and_updates_the_user(): void
    {
        $user = User::factory()->create(['theme' => 'light']);
        $this->actingAs($user);

        Livewire::test(ChatSettings::class)
            ->dispatch('open-chat-settings')
            ->set('theme', 'neon')
            ->call('saveAppearance')
            ->assertHasErrors('theme');

        $this->assertSame('light', $user->fresh()->theme);

        Livewire::test(ChatSettings::class)
            ->dispatch('open-chat-settings')
            ->set('theme', 'forest')
            ->call('saveAppearance')
            ->assertHasNoErrors()
            ->assertDispatched('instructions-saved');

        $this->assertSame('forest', $user->fresh()->theme);
    }

    public function test_closing_and_reopening_discards_unsaved_drafts(): void
    {
        $user = User::factory()->create(['ai_rules' => 'Saved rules']);
        $this->actingAs($user);

        Livewire::test(ChatSettings::class)
            ->dispatch('open-chat-settings')
            ->set('rules', 'Unsaved draft')
            ->call('closeSettings')
            ->assertSet('open', false)
            ->dispatch('open-chat-settings')
            ->assertSet('rules', 'Saved rules');
    }

    public function test_guests_can_open_the_modal_but_cannot_save(): void
    {
        Livewire::test(ChatSettings::class)
            ->dispatch('open-chat-settings')
            ->assertSet('open', true)
            ->assertSee('Settings are saved to your account.')
            ->set('tone', 'casual')
            ->call('saveAi')
            ->assertForbidden();

        Livewire::test(ChatSettings::class)
            ->call('saveAppearance')
            ->assertForbidden();
    }

    public function test_chat_page_settings_button_opens_the_modal_in_place(): void
    {
        $user = User::factory()->create();
        $conversation = Conversation::create(['owner_id' => $user->id]);
        $this->actingAs($user);

        $this->get(route('chats.show', $conversation))
            ->assertOk()
            ->assertSee('data-settings-trigger', false)
            ->assertSee('open-chat-settings', false)
            ->assertSeeLivewire(ChatSettings::class);
    }
}
