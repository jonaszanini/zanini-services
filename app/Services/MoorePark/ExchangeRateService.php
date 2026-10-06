<?php

namespace App\Services\MoorePark;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class ExchangeRateService
{
    public const CACHE_KEY = 'fx.usd_cad';

    public function usdToCad(): float
    {
        $cached = Cache::get(self::CACHE_KEY);

        if (is_numeric($cached) && (float) $cached > 0) {
            return round((float) $cached, 4);
        }

        $rate = $this->fetchUsdToCad();

        if ($rate !== null) {
            Cache::put(self::CACHE_KEY, $rate, now()->addHours(12));

            return $rate;
        }

        return round((float) config('admin.usd_cad_rate', 1.38), 4);
    }

    protected function fetchUsdToCad(): ?float
    {
        $bankOfCanada = $this->fetchBankOfCanada();

        if ($bankOfCanada !== null) {
            return $bankOfCanada;
        }

        return $this->fetchFrankfurter();
    }

    protected function fetchBankOfCanada(): ?float
    {
        try {
            $response = Http::timeout(4)->get('https://www.bankofcanada.ca/valet/observations/FXUSDCAD/json', [
                'recent' => 1,
            ]);

            if (! $response->ok()) {
                return null;
            }

            $value = $response->json('observations.0.FXUSDCAD.v');

            return $this->positiveRate($value);
        } catch (Throwable $e) {
            return null;
        }
    }

    protected function fetchFrankfurter(): ?float
    {
        try {
            $response = Http::timeout(4)->get('https://api.frankfurter.app/latest', [
                'from' => 'USD',
                'to' => 'CAD',
            ]);

            if (! $response->ok()) {
                return null;
            }

            return $this->positiveRate($response->json('rates.CAD'));
        } catch (Throwable $e) {
            return null;
        }
    }

    protected function positiveRate($value): ?float
    {
        if (! is_numeric($value) || (float) $value <= 0) {
            return null;
        }

        return round((float) $value, 4);
    }
}
