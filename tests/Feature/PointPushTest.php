<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\Point;
use App\Models\Sensor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class PointPushTest extends TestCase
{
    use RefreshDatabase;

    private Device $device;

    private Sensor $sensor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->device = Device::factory()->create(['code' => 'secret-code', 'active' => true]);
        $this->sensor = Sensor::factory()->create(['active' => true]);
        $this->device->sensors()->attach($this->sensor->id);
    }

    private function headerUrl(?int $deviceId = null, ?int $sensorId = null, string $query = '?value=21.5'): string
    {
        return '/point/push/'.($deviceId ?? $this->device->id).'/'.($sensorId ?? $this->sensor->id).$query;
    }

    private function legacyUrl(string $code = 'secret-code', string $query = '?value=21.5'): string
    {
        return '/point/push/'.$code.'/'.$this->device->id.'/'.$this->sensor->id.$query;
    }

    public function test_push_with_code_in_header_stores_a_point(): void
    {
        $this->withHeaders(['X-Device-Code' => 'secret-code'])
            ->get($this->headerUrl())
            ->assertOk();

        $this->assertDatabaseHas('points', [
            'device_id' => $this->device->id,
            'sensor_id' => $this->sensor->id,
            'value' => 21.5,
        ]);
    }

    public function test_push_with_code_in_header_does_not_log_legacy_usage(): void
    {
        Log::spy();

        $this->withHeaders(['X-Device-Code' => 'secret-code'])->get($this->headerUrl())->assertOk();

        Log::shouldNotHaveReceived('notice');
    }

    public function test_push_with_wrong_header_code_is_unauthorized(): void
    {
        $this->withHeaders(['X-Device-Code' => 'wrong'])
            ->get($this->headerUrl())
            ->assertUnauthorized();

        $this->assertSame(0, Point::count());
    }

    public function test_push_without_any_code_is_unauthorized(): void
    {
        $this->get($this->headerUrl())->assertUnauthorized();

        $this->assertSame(0, Point::count());
    }

    public function test_legacy_push_with_code_in_url_still_works_and_is_logged(): void
    {
        Log::spy();

        $this->get($this->legacyUrl())->assertOk();

        $this->assertDatabaseHas('points', ['device_id' => $this->device->id, 'value' => 21.5]);
        Log::shouldHaveReceived('notice')->once()->with(
            'Device pushed using the legacy URL code',
            ['device_id' => $this->device->id, 'header_sent' => false]
        );
    }

    public function test_legacy_url_is_logged_even_when_the_header_is_sent(): void
    {
        Log::spy();

        $this->withHeaders(['X-Device-Code' => 'secret-code'])->get($this->legacyUrl())->assertOk();

        Log::shouldHaveReceived('notice')->once()->with(
            'Device pushed using the legacy URL code',
            ['device_id' => $this->device->id, 'header_sent' => true]
        );
    }

    public function test_repeated_wrong_codes_are_throttled_on_both_routes(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->get($this->legacyUrl('wrong'))->assertUnauthorized();
        }

        $this->get($this->legacyUrl())->assertTooManyRequests();
        $this->withHeaders(['X-Device-Code' => 'secret-code'])
            ->get($this->headerUrl())
            ->assertTooManyRequests();
        $this->assertSame(0, Point::count());

        $this->travel(61)->seconds();

        $this->get($this->headerUrl())->assertOk();
    }

    public function test_successful_pushes_are_not_throttled(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->withHeaders(['X-Device-Code' => 'secret-code'])->get($this->headerUrl())->assertOk();
        }
    }

    public function test_legacy_push_with_wrong_code_is_unauthorized(): void
    {
        $this->get($this->legacyUrl('wrong'))->assertUnauthorized();

        $this->assertSame(0, Point::count());
    }

    public function test_header_code_takes_precedence_over_url_code(): void
    {
        $this->withHeaders(['X-Device-Code' => 'wrong'])
            ->get($this->legacyUrl())
            ->assertUnauthorized();
    }

    public function test_push_without_value_is_unauthorized(): void
    {
        $this->withHeaders(['X-Device-Code' => 'secret-code'])
            ->get($this->headerUrl(query: ''))
            ->assertUnauthorized();
    }

    public function test_push_for_inactive_device_is_unauthorized(): void
    {
        $this->device->forceFill(['active' => false])->save();

        $this->withHeaders(['X-Device-Code' => 'secret-code'])
            ->get($this->headerUrl())
            ->assertUnauthorized();
    }

    public function test_push_for_sensor_not_linked_to_device_is_unauthorized(): void
    {
        $other = Sensor::factory()->create(['active' => true]);

        $this->withHeaders(['X-Device-Code' => 'secret-code'])
            ->get($this->headerUrl(sensorId: $other->id))
            ->assertUnauthorized();
    }
}
