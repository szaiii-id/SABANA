<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Admin;

use App\Services\Admin\TotpService;
use Tests\TestCase;

final class TotpServiceTest extends TestCase
{
    private TotpService $totp;

    /** Base32 of the RFC 6238 ASCII test seed "12345678901234567890". */
    private const SECRET = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

    protected function setUp(): void
    {
        parent::setUp();
        $this->totp = new TotpService;
    }

    // RFC 6238 Appendix B (SHA-1), truncated to the 6-digit codes we issue.
    public function test_rfc6238_sha1_vectors(): void
    {
        $vectors = [
            59 => '287082',
            1111111109 => '081804',
            1111111111 => '050471',
            1234567890 => '005924',
            2000000000 => '279037',
            20000000000 => '353130',
        ];

        foreach ($vectors as $timestamp => $expected) {
            $this->assertSame(
                $expected,
                $this->totp->codeAt(self::SECRET, $timestamp),
                "RFC 6238 vector at T={$timestamp}"
            );
        }
    }

    public function test_verify_accepts_current_and_adjacent_window_and_rejects_others(): void
    {
        $now = 1234567890;
        $current = $this->totp->codeAt(self::SECRET, $now);
        $previous = $this->totp->codeAt(self::SECRET, $now - 30);
        $next = $this->totp->codeAt(self::SECRET, $now + 30);
        $tooOld = $this->totp->codeAt(self::SECRET, $now - 90);

        $this->assertNotNull($this->totp->verify(self::SECRET, $current, $now));
        $this->assertNotNull($this->totp->verify(self::SECRET, $previous, $now));
        $this->assertNotNull($this->totp->verify(self::SECRET, $next, $now));
        $this->assertNull($this->totp->verify(self::SECRET, $tooOld, $now));
        $this->assertNull($this->totp->verify(self::SECRET, '000000', $now));
    }

    public function test_verify_returns_the_matched_counter_for_replay_detection(): void
    {
        $now = 1234567890;
        $counter = $this->totp->verify(self::SECRET, $this->totp->codeAt(self::SECRET, $now + 30), $now);

        $this->assertSame(intdiv($now + 30, 30), $counter);
    }

    public function test_generated_secret_is_base32_and_unique(): void
    {
        $a = $this->totp->generateSecret();
        $b = $this->totp->generateSecret();

        $this->assertMatchesRegularExpression('/^[A-Z2-7]{32}$/', $a);
        $this->assertNotSame($a, $b);
    }

    public function test_provisioning_uri_follows_otpauth_scheme(): void
    {
        $uri = $this->totp->provisioningUri(self::SECRET, 'SABANA', 'admin@example.id');

        $this->assertStringStartsWith('otpauth://totp/SABANA%3Aadmin%40example.id', $uri);
        $this->assertStringContainsString('secret='.self::SECRET, $uri);
        $this->assertStringContainsString('issuer=SABANA', $uri);
    }
}
