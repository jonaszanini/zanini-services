<?php

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * Base class for tests that need a database. Uses RefreshDatabase against
 * the connection configured in phpunit.xml (SQLite in-memory by default).
 * A missing driver or failed migration fails the test; it is not skipped.
 */
abstract class IntegrationTestCase extends TestCase
{
    use RefreshDatabase;
}
