<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Services\AuthRateLimiter;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class AuthRateLimiterTest extends TestCase
{
    private AuthRateLimiter $limiter;

    protected function setUp(): void
    {
        parent::setUp();
        $this->limiter = new AuthRateLimiter;
    }

    public function test_check_throws_with_minutes_placeholder_replaced(): void
    {
        $key = 'rate-limit-check-'.uniqid();
        for ($i = 0; $i < 5; $i++) {
            RateLimiter::hit($key, 60);
        }

        try {
            $this->limiter->check($key, 5, 'Coba lagi dalam :minutes menit.');
            $this->fail('Expected ValidationException was not thrown.');
        } catch (ValidationException $e) {
            $this->assertSame(['Coba lagi dalam 1 menit.'], $e->errors()['nik']);
        }
    }

    public function test_check_passes_under_limit(): void
    {
        $key = 'rate-limit-under-'.uniqid();
        RateLimiter::hit($key, 60);

        $this->limiter->check($key, 5, 'Coba lagi dalam :minutes menit.');

        $this->assertTrue(true);
    }

    public function test_hit_increments_attempts(): void
    {
        $key = 'rate-limit-hit-'.uniqid();

        $this->limiter->hit($key, 60);
        $this->limiter->hit($key, 60);

        $this->assertSame(2, (int) RateLimiter::attempts($key));
    }

    public function test_clear_resets_all_given_keys(): void
    {
        $first = 'rate-limit-clear-a-'.uniqid();
        $second = 'rate-limit-clear-b-'.uniqid();
        RateLimiter::hit($first, 60);
        RateLimiter::hit($second, 60);

        $this->limiter->clear($first, $second);

        $this->assertSame(0, RateLimiter::attempts($first));
        $this->assertSame(0, RateLimiter::attempts($second));
    }
}
