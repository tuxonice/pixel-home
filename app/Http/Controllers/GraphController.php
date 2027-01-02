<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\Point;
use App\Models\Sensor;
use App\Support\Channel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class GraphController extends Controller
{
    public function show(Request $request): View
    {
        $selectedDeviceId = $request->query('device-id', null);
        $selectedSensorKey = $request->query('sensor-id', null);
        [$selectedSensorId, $selectedChannel] = Channel::parse($selectedSensorKey);
        $startDate = $request->query('start-date', date('Y-m-d H:i',
            mktime(0, 0, 0, date('m'), date('d') - 3, date('Y'))));
        $endDate = $request->query('end-date', date('Y-m-d H:i',
            mktime(23, 59, 59, date('m'), date('d'), date('Y'))));

        $devices = Device::where('active', 1)->orderBy('name', 'ASC')->get();

        if ($selectedDeviceId) {
            $selectedDevice = Device::find((int) $selectedDeviceId);
        } else {
            $selectedDevice = null;
        }

        if ($selectedSensorId) {
            $selectedSensor = Sensor::find($selectedSensorId);
        } else {
            $selectedSensor = null;
        }

        $constraints = [];

        if ($selectedDeviceId) {
            $constraints[] = ['device_id', $selectedDeviceId];
        }

        if ($selectedSensorId) {
            $constraints[] = ['sensor_id', $selectedSensorId];
            $constraints[] = ['channel', $selectedChannel];
        }

        if ($startDate) {
            $constraints[] = ['added_on', '>=', $startDate];
        }

        if ($endDate) {
            $constraints[] = ['added_on', '<=', $endDate];
        }

        $points = collect([]);
        $averageValue = 0;
        $minValue = null;
        $maxValue = null;
        $chartType = 'LineSeries';
        $channelLabel = null;
        if ($selectedDeviceId && $selectedSensorId) {
            $pointQuery = Point::where($constraints);

            $aggregates = $pointQuery->clone()->selectRaw('ROUND(AVG(value), 2) as avg_value, MIN(value) as min_value, MAX(value) as max_value')->first();
            $averageValue = $aggregates->avg_value ?? 0;
            $minValue = $aggregates->min_value;
            $maxValue = $aggregates->max_value;

            $points = $pointQuery->orderBy('added_on', 'asc')->get();

            $link = DB::table('device_sensor')
                ->where(
                    [
                        ['device_id', $selectedDeviceId],
                        ['sensor_id', $selectedSensorId],
                        ['channel', $selectedChannel],
                    ]
                )->first();

            $chartType = $link->chart_type ?? $chartType;

            if ($selectedSensor) {
                $channelLabel = Channel::label($selectedSensor->name, $selectedChannel, $link?->name);
            }
        }

        $user = Auth::user();
        $userTimeZone = $user->timezone;

        $data = [];
        foreach ($points as $point) {
            $data[] = ['date' => $point->added_on->setTimezone($userTimeZone)->format('Y-m-d H:i:s'), 'value' => $point->value];
        }
        $jsonData = json_encode($data);

        return View('partials.graph.show', [
            'points' => json_encode($jsonData),
            'selectedDeviceId' => $selectedDeviceId,
            'selectedDevice' => $selectedDevice,
            'selectedSensor' => $selectedSensor,
            'selectedSensorKey' => $selectedSensorKey,
            'channelLabel' => $channelLabel,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'devices' => $devices,
            'minValue' => $minValue,
            'maxValue' => $maxValue,
            'averageValue' => $averageValue,
            'chartType' => $chartType,
        ]);
    }
}
