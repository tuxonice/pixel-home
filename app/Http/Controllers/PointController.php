<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\Point;
use App\Models\Sensor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class PointController extends Controller
{
    /**
     * Wrong device codes allowed per minute, for each client IP and device.
     */
    private const MAX_FAILED_CODES = 10;

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        $selectedDeviceId = $request->input('device', null);
        $selectedSensorId = $request->input('sensor', null);

        $devices = Device::where('active', 1)->orderBy('name', 'ASC')->get();

        $constraints = [];

        if ($selectedDeviceId) {
            $constraints[] = ['device_id', $selectedDeviceId];
        }

        if ($selectedSensorId) {
            $constraints[] = ['sensor_id', $selectedSensorId];
        }

        if ($selectedDeviceId) {
            $selectedDevice = Device::find((int) $selectedDeviceId);
            $dataPoints = Point::where($constraints)->orderBy('added_on', 'DESC')->paginate(15);
        } else {
            $selectedDevice = null;
            $dataPoints = Point::orderBy('added_on', 'DESC')->paginate(15);
        }

        $graphUrl = null;
        if ($selectedSensorId && $selectedDeviceId) {
            $graphUrl = route('graph.show', ['device-id' => $selectedDeviceId, 'sensor-id' => $selectedSensorId]);
        }

        $user = Auth::user();

        return View('partials.point.index', [
            'dataPoints' => $dataPoints,
            'devices' => $devices,
            'selectedDevice' => $selectedDevice,
            'selectedSensorId' => $selectedSensorId,
            'selectedDeviceId' => $selectedDeviceId,
            'graphUrl' => $graphUrl,
            'userTimeZone' => $user->timezone,
        ]
        );
    }

    public function getSensor(Request $request): JsonResponse
    {
        $deviceId = $request->query('device-id', null);
        $device = Device::where('id', $deviceId)->first();

        return response()->json($device->sensors);
    }

    /**
     * Store a reading pushed by a device, with the device code in the
     * X-Device-Code header:
     *   /point/push/{deviceId}/{sensorId}?value=10.4
     */
    public function push(Request $request, int $deviceId, int $sensorId): void
    {
        $this->store($request, $deviceId, $sensorId, $request->header('X-Device-Code'));
    }

    /**
     * Legacy form with the device code in the URL, still accepted while the
     * devices are being migrated to the header:
     *   /point/push/{code}/{deviceId}/{sensorId}?value=10.4
     *
     * A code sent in the header wins over the one in the URL.
     */
    public function pushLegacy(Request $request, string $code, int $deviceId, int $sensorId): void
    {
        $headerCode = $request->header('X-Device-Code');

        $this->store($request, $deviceId, $sensorId, $headerCode, $code);
    }

    private function store(Request $request, int $deviceId, int $sensorId, mixed $headerCode, ?string $urlCode = null): void
    {
        $headerCode = is_string($headerCode) && $headerCode !== '' ? $headerCode : null;
        $code = $headerCode ?? $urlCode;

        if ($code === null || $code === '') {
            abort(401);
        }

        $sensorValue = $request->query('value', null);

        if (is_null($sensorValue)) {
            abort(401);
        }

        $sensor = Sensor::where([['active', 1], ['id', (int) $sensorId]])->first();
        if (! $sensor) {
            abort(401);
        }

        // Only failures count, so devices pushing often are never throttled.
        $limiterKey = 'point-push:'.$request->ip().':'.$deviceId;
        if (RateLimiter::tooManyAttempts($limiterKey, self::MAX_FAILED_CODES)) {
            abort(429);
        }

        $device = Device::where([['active', 1], ['code', $code], ['id', (int) $deviceId]])->first();
        if (! $device) {
            RateLimiter::hit($limiterKey);
            abort(401);
        }

        if (! $device->sensors()->where('sensors.id', $sensorId)->exists()) {
            abort(401);
        }

        if ($urlCode !== null) {
            Log::notice('Device pushed using the legacy URL code', [
                'device_id' => $device->id,
                'header_sent' => $headerCode !== null,
            ]);
        }

        $dataPoint = new Point;
        $dataPoint->sensor_id = $sensor->id;
        $dataPoint->device_id = $device->id;
        $dataPoint->value = $sensorValue;
        $dataPoint->added_on = date('Y-m-d H:i:s');
        $dataPoint->save();
    }
}
