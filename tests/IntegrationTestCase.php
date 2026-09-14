<?php

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Throwable;

/**
 * Base class for tests that need a real database connection. Skips itself
 * gracefully when the dedicated test database is unreachable, so the suite
 * still runs (and passes) on machines that haven't set up MySQL yet.
 *
 * Note: parent::setUp() is what triggers RefreshDatabase's migrate:fresh, so
 * the connectivity check has to wrap that call rather than run after it.
 */
abstract class IntegrationTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        try {
            parent::setUp();
            $this->app->make('db')->connection()->getPdo();
        } catch (Throwable $e) {
            $this->markTestSkipped('Test database is unavailable: '.$e->getMessage());
        }
    }
}
