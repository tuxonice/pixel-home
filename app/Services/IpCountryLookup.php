<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class IpCountryLookup
{
    /**
     * Resolve the ISO country code for an IP address, or null when unknown.
     *
     * Only successful lookups are cached.
     */
    public function countryCode(string $ip): ?string
    {
        // Private and reserved addresses can't be geolocated: skip the API call.
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return null;
        }

        $cached = Cache::get($this->cacheKey($ip));

        if (is_string($cached)) {
            return $cached;
        }

        $country = $this->fetch($ip);

        if ($country !== null) {
            Cache::put($this->cacheKey($ip), $country, config('access.country_cache_ttl'));
        }

        return $country;
    }

    private function fetch(string $ip): ?string
    {
        try {
            $response = Http::timeout(3)
                ->get(rtrim(config('access.lookup_url'), '/').'/'.$ip, ['fields' => 'status,message,countryCode']);
        } catch (Throwable $e) {
            Log::warning('IP country lookup failed', ['ip' => $ip, 'error' => $e->getMessage()]);

            return null;
        }

        if ($response->failed() || $response->json('status') !== 'success') {
            Log::warning('IP country lookup failed', [
                'ip' => $ip,
                'http_status' => $response->status(),
                'message' => $response->json('message'),
            ]);

            return null;
        }

        $country = $response->json('countryCode');

        return is_string($country) && $country !== '' ? strtoupper($country) : null;
    }

    private function cacheKey(string $ip): string
    {
        return 'ip-country:'.$ip;
    }
}
