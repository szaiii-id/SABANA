<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Cache;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Keep rate limiter and cache state isolated between tests; the
        // array cache store otherwise leaks attempts across test methods.
        Cache::flush();
    }
}
