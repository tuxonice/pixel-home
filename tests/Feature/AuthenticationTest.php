<?php

namespace Tests\Feature;

use App\Models\User;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered()
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_users_can_authenticate_using_the_login_screen()
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(RouteServiceProvider::HOME);
    }

    public function test_users_can_not_authenticate_with_invalid_password()
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_forgot_password_screen_can_be_rendered()
    {
        config(['auth.registration_enabled' => true]);

        $this->get('/forgot-password')
            ->assertOk()
            ->assertSee('Here you can easily retrieve a new password');
    }

    public function test_forgot_password_screen_shows_the_session_status()
    {
        config(['auth.registration_enabled' => true]);

        $this->withSession(['status' => 'We have emailed your password reset link!'])
            ->get('/forgot-password')
            ->assertOk()
            ->assertSee('We have emailed your password reset link!');
    }

    public function test_reset_link_can_be_requested()
    {
        config([
            'auth.registration_enabled' => true,
            'mail.from.address' => 'noreply@example.com',
        ]);

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email])
            ->assertSessionHas('status');
    }
}
