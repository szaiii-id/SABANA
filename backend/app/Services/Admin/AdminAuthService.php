<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\Admin;
use App\Repositories\Contracts\AdminRepositoryInterface;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

final class AdminAuthService
{
    public function __construct(
        private readonly AdminRepositoryInterface $adminRepository,
        private readonly AdminMfaService $mfaService
    ) {}

    /**
     * Password step of admin login.
     *
     * With MFA required, credentials never produce a full admin token
     * directly: the response carries a short-lived `mfa-challenge` token
     * (10 minutes, no admin ability) plus one of `mfa_required` (enrolled —
     * verify a code) or `mfa_enrollment_required` (not enrolled — enroll
     * first). With the kill-switch off, the legacy full token is issued and
     * `mfa_enrolled` reports the enrollment state.
     */
    public function login(array $credentials): array
    {
        $admin = $this->adminRepository->findByNip($credentials['nip']);

        if (! $admin || ! Hash::check($credentials['password'], $admin->password)) {
            throw ValidationException::withMessages(['nip' => ['Kredensial tidak cocok.']]);
        }

        if (! $admin->is_active) {
            throw ValidationException::withMessages(['nip' => ['Akun Anda dinonaktifkan.']]);
        }

        $this->adminRepository->updateLastLogin($admin->id);

        $enrolled = $this->mfaService->hasEnrolled($admin);

        if (! config('sabana.admin_mfa_required', true)) {
            return [
                'admin' => $admin,
                'token' => $this->issueAdminToken($admin),
                'mfa_enrolled' => $enrolled,
            ];
        }

        $challenge = $admin->createToken('AdminMfaChallenge', ['mfa-challenge'], now()->addMinutes(10));

        return [
            'admin' => $admin,
            'token' => null,
            'challenge_token' => $challenge->plainTextToken,
            'mfa_required' => $enrolled,
            'mfa_enrollment_required' => ! $enrolled,
        ];
    }

    /** Exchange a verified MFA challenge for a full admin token. */
    public function issueAdminToken(Admin $admin): string
    {
        $token = $admin->createToken('AdminToken', ['admin'], now()->addHours(12))->plainTextToken;

        // Establish the HttpOnly cookie session for SPA origins alongside
        // the bearer token (which non-browser clients continue to use).
        if (request()?->hasSession()) {
            Auth::guard('admin-web')->login($admin);
        }

        return $token;
    }

    public function logout(Admin $admin): void
    {
        $token = $admin->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();

            return;
        }

        $admin->tokens()->delete();
    }
}
