<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

final class AuthRateLimiter
{
    public function check(string $key, int $maxAttempts, string $messageTemplate): void
    {
        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            $seconds = RateLimiter::availableIn($key);
            $minutes = ceil($seconds / 60);
            $message = str_replace(':minutes', (string) $minutes, $messageTemplate);

            throw ValidationException::withMessages([
                'nik' => [$message],
            ]);
        }
    }

    public function hit(string $key, int $decaySeconds): void
    {
        RateLimiter::hit($key, $decaySeconds);
    }

    public function clear(string ...$keys): void
    {
        foreach ($keys as $key) {
            RateLimiter::clear($key);
        }
    }
}
