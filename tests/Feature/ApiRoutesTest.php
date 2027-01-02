<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_token_does_not_expose_a_user(): void
    {
        User::factory()->create();

        $this->getJson('/api/user?api_token=api_token')->assertNotFound();
    }
}
