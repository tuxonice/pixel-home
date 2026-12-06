<?php

namespace App\Http\Middleware;

use App\Services\IpCountryLookup;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Response;

class RestrictAccessByLocation
{
    public function __construct(private readonly IpCountryLookup $lookup) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! config('access.enabled') || $this->isAllowed((string) $request->ip())) {
            return $next($request);
        }

        abort(404);
    }

    private function isAllowed(string $ip): bool
    {
        if ($ip === '') {
            return false;
        }

        $allowedIps = config('access.allowed_ips');

        if ($allowedIps !== [] && IpUtils::checkIp($ip, $allowedIps)) {
            return true;
        }

        $allowedCountries = config('access.allowed_countries');

        if ($allowedCountries === []) {
            return false;
        }

        $country = $this->lookup->countryCode($ip);

        return $country !== null && in_array($country, $allowedCountries, true);
    }
}
