<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private const PAYLOAD = [
        'name' => 'New User',
        'email' => 'new@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ];

    public function test_register_form_returns_404_when_disabled(): void
    {
        config(['auth.registration_enabled' => false]);

        $this->get('/register')->assertNotFound();
    }

    public function test_registering_returns_404_and_creates_no_user_when_disabled(): void
    {
        config(['auth.registration_enabled' => false]);

        $this->post('/register', self::PAYLOAD)->assertNotFound();

        $this->assertDatabaseMissing('users', ['email' => 'new@example.com']);
        $this->assertGuest();
    }

    public function test_password_reset_routes_return_404_when_disabled(): void
    {
        config(['auth.registration_enabled' => false]);

        $this->get('/forgot-password')->assertNotFound();
        $this->post('/forgot-password', ['email' => 'a@example.com'])->assertNotFound();
        $this->get('/reset-password/some-token')->assertNotFound();
        $this->post('/reset-password', [])->assertNotFound();
    }

    public function test_login_is_available_when_registration_is_disabled(): void
    {
        config(['auth.registration_enabled' => false]);

        $this->get('/login')->assertOk();
    }

    public function test_register_form_can_be_rendered_when_enabled(): void
    {
        config(['auth.registration_enabled' => true]);

        $this->get('/register')->assertOk();
    }

    public function test_new_user_can_register_when_enabled(): void
    {
        config(['auth.registration_enabled' => true]);

        $this->post('/register', self::PAYLOAD)->assertRedirect('/dashboard');

        $this->assertAuthenticated();
        $this->assertSame(1, User::where('email', 'new@example.com')->count());
    }
}
