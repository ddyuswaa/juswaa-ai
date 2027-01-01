<?php


/**
 * Covers registration test behavior with automated tests.
 */

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response
            ->assertOk()
            ->assertSeeVolt('pages.auth.register');
    }

    public function test_new_users_can_register_with_a_valid_invite_code(): void
    {
        config(['services.registration.invite_code' => 'test-invite-code']);

        $component = Volt::test('pages.auth.register')
            ->set('name', 'Test User')
            ->set('email', 'test@example.com')
            ->set('password', 'password')
            ->set('password_confirmation', 'password')
            ->set('inviteCode', 'test-invite-code');

        $component->call('register');

        $component->assertRedirect(route('chats.index', absolute: false));

        $this->assertAuthenticated();
    }

    public function test_registration_is_rejected_without_a_valid_invite_code(): void
    {
        config(['services.registration.invite_code' => 'test-invite-code']);

        Volt::test('pages.auth.register')
            ->set('name', 'Test User')
            ->set('email', 'test@example.com')
            ->set('password', 'password')
            ->set('password_confirmation', 'password')
            ->set('inviteCode', 'wrong-code')
            ->call('register')
            ->assertHasErrors(['inviteCode']);

        $this->assertGuest();
        $this->assertSame(0, User::count());
    }

    public function test_registration_is_closed_when_no_invite_code_is_configured(): void
    {
        config(['services.registration.invite_code' => null]);

        Volt::test('pages.auth.register')
            ->set('name', 'Test User')
            ->set('email', 'test@example.com')
            ->set('password', 'password')
            ->set('password_confirmation', 'password')
            ->set('inviteCode', 'anything')
            ->call('register')
            ->assertHasErrors(['inviteCode']);

        $this->assertGuest();
    }
}
