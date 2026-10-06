<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected function setUp(): void
    {
        parent::setUp();

        Http::fake([
            'www.bankofcanada.ca/*' => Http::response([
                'observations' => [
                    ['FXUSDCAD' => ['v' => '1.3800']],
                ],
            ], 200),
            'api.frankfurter.app/*' => Http::response([
                'rates' => ['CAD' => 1.38],
            ], 200),
        ]);
    }
}

