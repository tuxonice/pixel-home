<?php

namespace App\Support;

/**
 * A channel is one reading of a device: a sensor type plus a channel number, so
 * that a device can report the same type more than once (e.g. two voltages).
 *
 * In forms and query strings it is written "sensorId" for channel 1 and
 * "sensorId:channel" for the others.
 */
final class Channel
{
    public static function key(int $sensorId, int $channel): string
    {
        return $channel === 1 ? (string) $sensorId : $sensorId.':'.$channel;
    }

    /**
     * @return array{0: int, 1: int} sensor id (0 when none) and channel
     */
    public static function parse(mixed $key): array
    {
        if (! is_string($key) && ! is_int($key)) {
            return [0, 1];
        }

        [$sensorId, $channel] = array_pad(explode(':', (string) $key, 2), 2, 1);

        return [(int) $sensorId, max(1, (int) $channel)];
    }

    public static function label(string $sensorName, int $channel, ?string $name = null): string
    {
        if ($name !== null && $name !== '') {
            return $name;
        }

        return $channel === 1 ? $sensorName : $sensorName.' ('.$channel.')';
    }
}
