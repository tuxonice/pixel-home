<?php

namespace Tests\Feature;

use App\Models\Sensor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeviceControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * User Can View Sensor List.
     *
     * @return void
     */
    public function test_user_can_view_device_list()
    {
        /** @var User $user */
        $user = User::factory()->create([
            'password' => bcrypt($password = 'i-love-laravel'),
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => $password,
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);

        $response = $this->get('/device/list');

        $response->assertStatus(200);
        $response->assertSeeText('Devices');
    }

    public function test_user_can_view_new_device_form()
    {
        /** @var User $user */
        $user = User::factory()->create([
            'password' => bcrypt($password = 'i-love-laravel'),
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => $password,
        ]);

        $this->assertAuthenticatedAs($user);
        $response = $this->get('/device/create');

        $response->assertStatus(200);
        $response->assertViewIs('partials.device.create');
    }

    public function test_new_device_form_suggests_a_long_random_code()
    {
        $this->actingAs(User::factory()->create());

        $code = $this->get('/device/create')->viewData('code');

        $this->assertSame(32, strlen($code));
        $this->assertNotSame($code, $this->get('/device/create')->viewData('code'));
    }

    public function test_user_can_create_new_device()
    {
        /** @var User $user */
        $user = User::factory()->create([
            'password' => bcrypt($password = 'i-love-laravel'),
        ]);

        $sensor = Sensor::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => $password,
        ]);

        $this->assertAuthenticatedAs($user);
        $response = $this->get('/device/create');

        $response->assertStatus(200);
        $response->assertViewIs('partials.device.create');

        $response = $this->post('/device', [
            'name' => 'test-sensor',
            'location' => 'test-location',
            'code' => '12345',
            'sensor_id' => $sensor->id,
            'active' => 1,
        ]);

        $response->assertStatus(302);
        $response->assertRedirect('device/list');
    }
}
