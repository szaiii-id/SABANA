<?php

declare(strict_types=1);

namespace App\Services\Admin;

/**
 * Minimal RFC 6238 TOTP (SHA-1, 30s step, 6 digits) — no new dependency.
 * Stateless and Octane-safe: no request state is ever stored here.
 */
final class TotpService
{
    private const PERIOD = 30;

    private const DIGITS = 6;

    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public function generateSecret(): string
    {
        return $this->base32Encode(random_bytes(20));
    }

    public function codeAt(string $secret, int $timestamp): string
    {
        return $this->hotp($secret, intdiv($timestamp, self::PERIOD));
    }

    /**
     * Verify a code within a ±1 timestep window.
     *
     * @return int|null the matched counter (for replay detection), or null
     */
    public function verify(string $secret, string $code, int $timestamp): ?int
    {
        $code = preg_replace('/\s+/', '', $code) ?? '';

        if (! preg_match('/^\d{6}$/', $code)) {
            return null;
        }

        $counter = intdiv($timestamp, self::PERIOD);

        foreach ([$counter - 1, $counter, $counter + 1] as $candidate) {
            if ($candidate >= 0 && hash_equals($this->hotp($secret, $candidate), $code)) {
                return $candidate;
            }
        }

        return null;
    }

    public function provisioningUri(string $secret, string $issuer, string $account): string
    {
        $label = urlencode($issuer.':'.$account);

        return 'otpauth://totp/'.$label
            .'?secret='.$secret
            .'&issuer='.urlencode($issuer)
            .'&algorithm=SHA1&digits='.self::DIGITS.'&period='.self::PERIOD;
    }

    private function hotp(string $secret, int $counter): string
    {
        $key = $this->base32Decode($secret);
        // 8-byte big-endian counter (pack 'J' would be machine byte order).
        $counterBin = pack('N', intdiv($counter, 4294967296)).pack('N', $counter % 4294967296);
        $hash = hash_hmac('sha1', $counterBin, $key, true);
        $offset = ord($hash[19]) & 0x0F;
        $value = ((ord($hash[$offset]) & 0x7F) << 24)
            | (ord($hash[$offset + 1]) << 16)
            | (ord($hash[$offset + 2]) << 8)
            | ord($hash[$offset + 3]);

        return str_pad((string) ($value % (10 ** self::DIGITS)), self::DIGITS, '0', STR_PAD_LEFT);
    }

    private function base32Encode(string $data): string
    {
        $bits = 0;
        $value = 0;
        $output = '';

        $length = strlen($data);
        for ($i = 0; $i < $length; $i++) {
            $value = ($value << 8) | ord($data[$i]);
            $bits += 8;
            while ($bits >= 5) {
                $output .= self::ALPHABET[($value >> ($bits - 5)) & 0x1F];
                $bits -= 5;
            }
        }

        if ($bits > 0) {
            $output .= self::ALPHABET[($value << (5 - $bits)) & 0x1F];
        }

        return $output;
    }

    private function base32Decode(string $data): string
    {
        $data = strtoupper(rtrim($data, '='));
        $bits = 0;
        $value = 0;
        $output = '';

        $length = strlen($data);
        for ($i = 0; $i < $length; $i++) {
            $index = strpos(self::ALPHABET, $data[$i]);

            if ($index === false) {
                return '';
            }

            $value = ($value << 5) | $index;
            $bits += 5;

            if ($bits >= 8) {
                $output .= chr(($value >> ($bits - 8)) & 0xFF);
                $bits -= 8;
            }
        }

        return $output;
    }
}
