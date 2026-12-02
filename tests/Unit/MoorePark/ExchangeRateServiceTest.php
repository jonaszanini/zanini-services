<?php

namespace Tests\Unit\MoorePark;

use App\Models\MoorePark\Guest;
use App\Services\MoorePark\ExchangeRateService;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ExchangeRateServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Http::swap(new HttpFactory);
        Cache::forget(ExchangeRateService::CACHE_KEY);
    }

    public function test_airbnb_display_name_prefixes_the_guest(): void
    {
        $guest = new Guest([
            'name' => 'Sam Guest',
            'source' => Guest::SOURCE_AIRBNB,
        ]);

        $this->assertSame('Airbnb · Sam Guest', $guest->displayName());
    }

    public function test_usd_to_cad_uses_the_bank_of_canada_rate(): void
    {
        Cache::forget(ExchangeRateService::CACHE_KEY);

        Http::fake([
            'www.bankofcanada.ca/*' => Http::response([
                'observations' => [
                    ['FXUSDCAD' => ['v' => '1.4321']],
                ],
            ], 200),
        ]);

        $rate = app(ExchangeRateService::class)->usdToCad();

        $this->assertEquals(1.4321, $rate);
    }

    public function test_usd_to_cad_falls_back_to_config_when_feeds_fail(): void
    {
        Cache::forget(ExchangeRateService::CACHE_KEY);
        config(['admin.usd_cad_rate' => 1.25]);

        Http::fake([
            '*' => Http::response('unavailable', 503),
        ]);

        $rate = app(ExchangeRateService::class)->usdToCad();

        $this->assertEquals(1.25, $rate);
    }

    public function test_usd_to_cad_round_trips_cached_scalar_rate(): void
    {
        Cache::forget(ExchangeRateService::CACHE_KEY);
        Cache::put(ExchangeRateService::CACHE_KEY, 1.5555, now()->addHour());

        Http::fake([
            '*' => Http::response('should not be called', 500),
        ]);

        $rate = app(ExchangeRateService::class)->usdToCad();

        $this->assertSame(1.5555, $rate);
        $this->assertSame(1.5555, Cache::get(ExchangeRateService::CACHE_KEY));
    }
}
