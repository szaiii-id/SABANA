<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\Admin;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Admin TOTP enrollment and verification.
 *
 * Invariants enforced here:
 * - a pending secret is not "enrolled" until the admin proves possession
 *   by submitting a valid code (totp_confirmed_at);
 * - every accepted timestep can be used once (totp_last_counter);
 * - recovery codes are stored bcrypt-hashed and consumed on use.
 *
 * The service is stateless (no per-request data on $this) for Octane.
 */
final class AdminMfaService
{
    private const RECOVERY_CODE_COUNT = 8;

    public function __construct(
        private readonly TotpService $totp
    ) {}

    public function hasEnrolled(Admin $admin): bool
    {
        return $admin->totp_confirmed_at !== null;
    }

    /** Generate (or regenerate) a pending secret awaiting confirmation. */
    public function startEnrollment(Admin $admin): array
    {
        $secret = $this->totp->generateSecret();

        $admin->forceFill([
            'totp_secret' => $secret,
            'totp_confirmed_at' => null,
            'mfa_recovery_codes' => null,
            'totp_last_counter' => null,
        ])->save();

        return [
            'secret' => $secret,
            'uri' => $this->totp->provisioningUri($secret, 'SABANA', $admin->nip),
        ];
    }

    /**
     * Confirm enrollment with a valid TOTP code.
     *
     * @return string[] plaintext recovery codes (shown exactly once)
     */
    public function confirmEnrollment(Admin $admin, string $code): array
    {
        if (! $admin->totp_secret) {
            throw ValidationException::withMessages(['code' => ['Sesi pendaftaran MFA tidak ditemukan. Mulai lagi dari awal.']]);
        }

        $counter = $this->totp->verify($admin->totp_secret, $code, now()->timestamp);

        if ($counter === null) {
            throw ValidationException::withMessages(['code' => ['Kode autentikator tidak cocok.']]);
        }

        $recoveryCodes = $this->generateRecoveryCodes();

        $admin->forceFill([
            'totp_confirmed_at' => now(),
            'mfa_recovery_codes' => array_map(fn (string $c): string => Hash::make($c), $recoveryCodes),
            'totp_last_counter' => $counter,
        ])->save();

        return $recoveryCodes;
    }

    /** Verify a TOTP or recovery code at the login challenge step. */
    public function verifyChallenge(Admin $admin, string $code): void
    {
        if (! $this->hasEnrolled($admin) || ! $admin->totp_secret) {
            throw ValidationException::withMessages(['code' => ['MFA belum diaktifkan untuk akun ini.']]);
        }

        if ($this->consumeRecoveryCode($admin, $code)) {
            return;
        }

        $counter = $this->totp->verify($admin->totp_secret, $code, now()->timestamp);

        if ($counter === null || ($admin->totp_last_counter !== null && $counter <= $admin->totp_last_counter)) {
            throw ValidationException::withMessages(['code' => ['Kode autentikator tidak cocok atau sudah digunakan.']]);
        }

        $admin->forceFill(['totp_last_counter' => $counter])->save();
    }

    /** Disable MFA; requires the account password plus a valid code. */
    public function disable(Admin $admin, string $password, string $code): void
    {
        if (! Hash::check($password, $admin->password)) {
            throw ValidationException::withMessages(['password' => ['Kata sandi tidak cocok.']]);
        }

        // Reuses challenge semantics: TOTP (replay-safe) or a recovery code.
        $this->verifyChallenge($admin, $code);

        $admin->forceFill([
            'totp_secret' => null,
            'totp_confirmed_at' => null,
            'mfa_recovery_codes' => null,
            'totp_last_counter' => null,
        ])->save();
    }

    private function consumeRecoveryCode(Admin $admin, string $code): bool
    {
        $hashes = $admin->mfa_recovery_codes;

        if (! is_array($hashes) || $hashes === []) {
            return false;
        }

        $normalized = Str::lower(trim($code));

        foreach ($hashes as $index => $hash) {
            if (is_string($hash) && Hash::check($normalized, $hash)) {
                unset($hashes[$index]);
                $admin->forceFill(['mfa_recovery_codes' => array_values($hashes)])->save();

                return true;
            }
        }

        return false;
    }

    /** @return string[] */
    private function generateRecoveryCodes(): array
    {
        $codes = [];

        for ($i = 0; $i < self::RECOVERY_CODE_COUNT; $i++) {
            $codes[] = Str::lower(Str::random(4).'-'.Str::random(4).'-'.Str::random(4));
        }

        return $codes;
    }
}
