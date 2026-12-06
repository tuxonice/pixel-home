<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RestrictAccessByLocationTest extends TestCase
{
    private const PUBLIC_IP = '203.0.113.10';

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        config([
            'access.enabled' => true,
            'access.allowed_ips' => [],
            'access.allowed_countries' => [],
            'access.country_cache_ttl' => 3600,
        ]);
    }

    private function getFrom(string $ip, string $uri = '/login')
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip])->get($uri);
    }

    private function fakeCountry(string $countryCode)
    {
        Http::fake(['ip-api.com/*' => Http::response(['status' => 'success', 'countryCode' => $countryCode])]);
    }

    public function test_everything_is_allowed_when_disabled(): void
    {
        config(['access.enabled' => false]);
        Http::fake();

        $this->getFrom(self::PUBLIC_IP)->assertOk();

        Http::assertNothingSent();
    }

    public function test_allowed_ip_passes_without_country_lookup(): void
    {
        config(['access.allowed_ips' => [self::PUBLIC_IP]]);
        Http::fake();

        $this->getFrom(self::PUBLIC_IP)->assertOk();

        Http::assertNothingSent();
    }

    public function test_allowed_ip_range_passes(): void
    {
        config(['access.allowed_ips' => ['203.0.113.0/24']]);

        $this->getFrom(self::PUBLIC_IP)->assertOk();
    }

    public function test_unknown_ip_without_allowed_countries_gets_404(): void
    {
        config(['access.allowed_ips' => ['198.51.100.1']]);
        Http::fake();

        $this->getFrom(self::PUBLIC_IP)->assertNotFound();

        Http::assertNothingSent();
    }

    public function test_ip_from_allowed_country_passes(): void
    {
        config(['access.allowed_countries' => ['PT', 'ES']]);
        $this->fakeCountry('PT');

        $this->getFrom(self::PUBLIC_IP)->assertOk();

        Http::assertSent(fn ($request) => str_starts_with($request->url(), 'http://ip-api.com/json/'.self::PUBLIC_IP)
            && $request['fields'] === 'status,message,countryCode');
    }

    public function test_ip_from_other_country_gets_404(): void
    {
        config(['access.allowed_countries' => ['PT']]);
        $this->fakeCountry('US');

        $this->getFrom(self::PUBLIC_IP)->assertNotFound();
    }

    public function test_restriction_also_covers_the_push_endpoint(): void
    {
        config(['access.allowed_countries' => ['PT']]);
        $this->fakeCountry('US');

        $this->getFrom(self::PUBLIC_IP, '/point/push/code/1/1?value=1')->assertNotFound();
    }

    public function test_country_is_cached_per_ip(): void
    {
        config(['access.allowed_countries' => ['PT']]);
        $this->fakeCountry('PT');

        $this->getFrom(self::PUBLIC_IP)->assertOk();
        $this->getFrom(self::PUBLIC_IP)->assertOk();

        Http::assertSentCount(1);
        $this->assertSame('PT', Cache::get('ip-country:'.self::PUBLIC_IP));
    }

    public function test_failed_lookup_is_denied_and_not_cached(): void
    {
        config(['access.allowed_countries' => ['PT']]);
        Http::fake(['ip-api.com/*' => Http::response(['status' => 'fail', 'message' => 'reserved range'])]);

        $this->getFrom(self::PUBLIC_IP)->assertNotFound();

        $this->assertNull(Cache::get('ip-country:'.self::PUBLIC_IP));
    }

    public function test_lookup_http_error_is_denied(): void
    {
        config(['access.allowed_countries' => ['PT']]);
        Http::fake(['ip-api.com/*' => Http::response('', 429)]);

        $this->getFrom(self::PUBLIC_IP)->assertNotFound();
    }

    public function test_private_ip_is_denied_without_lookup(): void
    {
        config(['access.allowed_countries' => ['PT']]);
        Http::fake();

        $this->getFrom('192.168.1.20')->assertNotFound();

        Http::assertNothingSent();
    }
}
