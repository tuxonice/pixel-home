<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\Point;
use App\Models\Sensor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SensorChannelTest extends TestCase
{
    use RefreshDatabase;

    private Device $device;

    private Sensor $voltage;

    protected function setUp(): void
    {
        parent::setUp();

        $this->device = Device::factory()->create(['code' => 'secret-code', 'active' => true]);
        $this->voltage = Sensor::factory()->create(['name' => 'Voltage', 'active' => true]);
        $this->device->sensors()->attach($this->voltage->id);
    }

    private function addShuntChannel(): void
    {
        $this->actingAs(User::factory()->create()->fresh())->patch("/device/{$this->device->id}", [
            'name' => $this->device->name,
            'location' => $this->device->location,
            'code' => 'secret-code',
            'active' => 1,
            'sensor_id' => $this->voltage->id,
            'sensor_name' => 'Shunt voltage',
        ])->assertRedirect();
    }

    private function push(string $query): int
    {
        return $this->withHeaders(['X-Device-Code' => 'secret-code'])
            ->get("/point/push/{$this->device->id}/{$this->voltage->id}?{$query}")
            ->status();
    }

    private function channels(): array
    {
        return DB::table('device_sensor')->orderBy('channel')->pluck('name', 'channel')->all();
    }

    public function test_the_same_sensor_type_can_be_added_twice(): void
    {
        $this->addShuntChannel();

        $this->assertSame([1 => null, 2 => 'Shunt voltage'], $this->channels());
    }

    public function test_push_stores_the_point_on_its_channel(): void
    {
        $this->addShuntChannel();

        $this->assertSame(200, $this->push('value=12'));
        $this->assertSame(200, $this->push('channel=2&value=3'));

        $this->assertSame([1, 2], Point::orderBy('channel')->pluck('channel')->map(fn ($c) => (int) $c)->all());
    }

    public function test_push_to_an_unknown_or_malformed_channel_is_rejected(): void
    {
        $this->assertSame(401, $this->push('channel=2&value=3'));
        $this->assertSame(401, $this->push('channel=abc&value=3'));
        $this->assertSame(401, $this->push('channel[]=1&value=3'));
        $this->assertSame(0, Point::count());
    }

    public function test_graph_and_list_show_only_the_selected_channel(): void
    {
        $this->addShuntChannel();
        $this->push('value=12');
        $this->push('channel=2&value=3');

        $this->get("/graph/show?device-id={$this->device->id}&sensor-id={$this->voltage->id}:2")
            ->assertOk()
            ->assertViewHas('channelLabel', 'Shunt voltage')
            ->assertViewHas('maxValue', fn ($max) => (float) $max === 3.0);

        $this->get("/graph/show?device-id={$this->device->id}&sensor-id={$this->voltage->id}")
            ->assertViewHas('maxValue', fn ($max) => (float) $max === 12.0);

        $this->get("/data-points/list?device={$this->device->id}&sensor={$this->voltage->id}:2")
            ->assertOk()
            ->assertViewHas('dataPoints', fn ($points) => $points->total() === 1)
            ->assertSee('<td>Shunt voltage</td>', false);

        $this->getJson("/data-points/getSensor?device-id={$this->device->id}")
            ->assertExactJson([
                ['id' => (string) $this->voltage->id, 'name' => 'Voltage'],
                ['id' => $this->voltage->id.':2', 'name' => 'Shunt voltage'],
            ]);
    }

    public function test_channels_can_be_renamed(): void
    {
        $this->addShuntChannel();

        $this->patch("/device/{$this->device->id}/sensor/names", [
            'names' => [$this->voltage->id => 'Bus voltage', $this->voltage->id.':2' => 'Shunt'],
        ])->assertRedirect();

        $this->assertSame([1 => 'Bus voltage', 2 => 'Shunt'], $this->channels());
        $this->get("/device/{$this->device->id}/edit")->assertOk()->assertSee('channel=2&amp;value=', false);
    }

    public function test_removing_a_channel_keeps_the_others(): void
    {
        $this->addShuntChannel();

        $this->patch("/device/{$this->device->id}/sensor/delete", ['channel' => $this->voltage->id.':2']);

        $this->assertSame([1 => null], $this->channels());

        $this->patch("/device/{$this->device->id}/sensor/delete");

        $this->assertSame([1 => null], $this->channels());
    }
}
