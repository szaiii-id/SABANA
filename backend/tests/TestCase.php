<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Dijalankan sebelum trait (termasuk RefreshDatabase) melakukan migrate:fresh,
     * sehingga database development tidak sempat tersentuh.
     */
    protected function setUpTraits()
    {
        $this->guardAgainstRunningOnNonTestDatabase();

        return parent::setUpTraits();
    }

    protected function setUp(): void
    {
        parent::setUp();

        // Keep rate limiter and cache state isolated between tests; the
        // array cache store otherwise leaks attempts across test methods.
        Cache::flush();
    }

    /**
     * `RefreshDatabase` menjalankan migrate:fresh, jadi salah sasaran berarti
     * database development ikut terhapus. Gagal cepat sebelum itu terjadi.
     */
    private function guardAgainstRunningOnNonTestDatabase(): void
    {
        $connection = config('database.default');
        $database = (string) config("database.connections.{$connection}.database");

        if (! str_ends_with($database, '_test')) {
            throw new RuntimeException(
                "Refusing to run tests against \"{$database}\". ".
                'Tests must use a *_test database (see backend/phpunit.xml).'
            );
        }
    }
}
