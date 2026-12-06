<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PulseDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/pulse')->assertRedirect('/login');
    }

    public function test_user_not_in_allowed_list_is_forbidden(): void
    {
        config(['pulse.allowed_emails' => ['admin@example.com']]);

        $this->actingAs(User::factory()->create(['email' => 'other@example.com']))
            ->get('/pulse')
            ->assertForbidden();
    }

    public function test_user_in_allowed_list_can_view_dashboard(): void
    {
        config(['pulse.allowed_emails' => ['admin@example.com']]);

        $this->actingAs(User::factory()->create(['email' => 'admin@example.com']))
            ->get('/pulse')
            ->assertOk();
    }

    public function test_nobody_can_view_dashboard_when_list_is_empty(): void
    {
        config(['pulse.allowed_emails' => []]);

        $this->actingAs(User::factory()->create())
            ->get('/pulse')
            ->assertForbidden();
    }
}
