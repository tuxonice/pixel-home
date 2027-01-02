<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\Sensor;
use App\Support\Channel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DeviceController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        $devices = Device::paginate(15);

        return View('partials.device.index', ['devices' => $devices]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        $code = Str::random(32);
        $sensors = Sensor::where('active', 1)->get();

        return View('partials.device.create', ['code' => $code, 'sensors' => $sensors]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $device = new Device;
        $device->name = $request->name;
        $device->location = $request->location;
        $device->code = $request->code;
        $device->active = $request->active;
        $device->save();
        $device->sensors()->attach($request->sensor_id);

        return redirect()->route('device.list');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Device $device): View
    {
        $sensors = Sensor::where('active', 1)->get();

        return View('partials.device.edit', ['device' => $device, 'sensors' => $sensors]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Device $device): RedirectResponse
    {
        $request->validate(['sensor_name' => 'nullable|string|max:64']);

        $device->name = $request->name;
        $device->location = $request->location;
        $device->code = $request->code;
        $device->active = $request->has('active') ? 1 : 0;
        if ((int) $request->sensor_id) {
            $this->addChannel($device, (int) $request->sensor_id, $request->input('sensor_name'));
        }

        $device->update();

        return redirect()->route('device.edit', ['device' => $device]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function deleteSensor(Request $request, Device $device): RedirectResponse
    {
        [$sensorId, $channel] = Channel::parse($request->input('channel'));

        // detach() without an id would remove every sensor of the device.
        if ($sensorId) {
            $device->sensors()->wherePivot('channel', $channel)->detach($sensorId);
        }

        return redirect()->route('device.edit', ['device' => $device]);
    }

    /**
     * Rename the channels of a device.
     */
    public function renameSensors(Request $request, Device $device): RedirectResponse
    {
        $request->validate([
            'names' => 'array',
            'names.*' => 'nullable|string|max:64',
        ]);

        foreach ($request->input('names', []) as $key => $name) {
            [$sensorId, $channel] = Channel::parse($key);

            $device->sensors()->wherePivot('channel', $channel)->updateExistingPivot($sensorId, ['name' => $name]);
        }

        return redirect()->route('device.edit', ['device' => $device]);
    }

    /**
     * Link a sensor type to the device on the lowest channel it does not use yet.
     */
    private function addChannel(Device $device, int $sensorId, ?string $name): void
    {
        $used = $device->sensors()->where('sensors.id', $sensorId)->get()->pluck('pivot.channel');

        $channel = 1;
        while ($used->contains($channel)) {
            $channel++;
        }

        $device->sensors()->attach($sensorId, ['channel' => $channel, 'name' => $name]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Device $device): RedirectResponse
    {
        $device->sensors()->detach();
        $device->delete();

        return redirect()->route('device.list');
    }
}
