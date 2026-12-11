<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin\Auth;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\AdminResource;
use App\Models\ActivityLog;
use App\Services\Admin\AdminAuthService;
use App\Services\Admin\AdminMfaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * MFA endpoints. `verify`/`enroll/*` at the gate accept the short-lived
 * mfa-challenge token (or a full admin token when enrolling from the
 * profile); `disable` always requires a full admin token and lives under
 * the profile prefix. Ability checks happen here, not in middleware,
 * because the same endpoints serve both token kinds.
 */
final class AdminMfaController extends Controller
{
    public function __construct(
        private readonly AdminMfaService $mfaService,
        private readonly AdminAuthService $authService
    ) {}

    public function verify(Request $request): JsonResponse
    {
        $this->ensureChallengeAbility($request);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:64'],
        ]);

        $key = 'admin-mfa-verify:'.$request->user()->id.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['code' => ['Terlalu banyak percobaan. Silakan coba lagi beberapa saat lagi.']]);
        }

        try {
            $this->mfaService->verifyChallenge($request->user(), $validated['code']);
        } catch (ValidationException $e) {
            RateLimiter::hit($key, 300);
            throw $e;
        }

        RateLimiter::clear($key);
        $this->logActivity($request, 'mfa_verified', 'Verifikasi MFA');

        return response()->json([
            'success' => true,
            'message' => 'Verifikasi berhasil. Selamat bertugas.',
            'data' => [
                'admin' => new AdminResource($request->user()),
                'token' => $this->authService->issueAdminToken($request->user()),
                'mfa_enrolled' => true,
            ],
        ]);
    }

    public function startEnrollment(Request $request): JsonResponse
    {
        $this->ensureChallengeOrAdminAbility($request);

        $enrollment = $this->mfaService->startEnrollment($request->user());

        return response()->json([
            'success' => true,
            'message' => 'Pindai kode QR atau masukkan kunci rahasia ke aplikasi autentikator Anda.',
            'data' => $enrollment,
        ]);
    }

    public function confirmEnrollment(Request $request): JsonResponse
    {
        $this->ensureChallengeOrAdminAbility($request);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:64'],
        ]);

        $recoveryCodes = $this->mfaService->confirmEnrollment($request->user(), $validated['code']);
        $this->logActivity($request, 'mfa_enrolled', 'MFA diaktifkan');

        $data = [
            'admin' => new AdminResource($request->user()),
            'mfa_enrolled' => true,
            'recovery_codes' => $recoveryCodes,
        ];

        $token = $request->user()->currentAccessToken();

        // A challenge token graduates to a full admin token; an existing
        // full token (profile enrollment) simply stays valid.
        if ($token && ! $token->can('admin')) {
            $data['token'] = $this->authService->issueAdminToken($request->user());
            $this->logActivity($request, 'login', 'Login');
        }

        return response()->json([
            'success' => true,
            'message' => 'Autentikasi dua faktor aktif. Simpan kode pemulihan di tempat aman.',
            'data' => $data,
        ]);
    }

    public function disable(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string'],
            'code' => ['required', 'string', 'max:64'],
        ]);

        $this->mfaService->disable($request->user(), $validated['password'], $validated['code']);
        $this->logActivity($request, 'mfa_disabled', 'MFA dinonaktifkan');

        return response()->json([
            'success' => true,
            'message' => 'Autentikasi dua faktor dinonaktifkan.',
            'data' => ['mfa_enrolled' => false],
        ]);
    }

    public function status(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Status MFA.',
            'data' => ['mfa_enrolled' => $this->mfaService->hasEnrolled($request->user())],
        ]);
    }

    private function ensureChallengeAbility(Request $request): void
    {
        $token = $request->user()?->currentAccessToken();

        if (! $token || ! $token->can('mfa-challenge') || $token->can('admin')) {
            abort(403, 'Token tantangan MFA diperlukan.');
        }
    }

    private function ensureChallengeOrAdminAbility(Request $request): void
    {
        $token = $request->user()?->currentAccessToken();

        if (! $token || (! $token->can('mfa-challenge') && ! $token->can('admin'))) {
            abort(403, 'Sesi tidak memiliki izin untuk mengatur MFA.');
        }
    }

    private function logActivity(Request $request, string $action, string $label): void
    {
        $admin = $request->user();

        ActivityLog::log('admin', $admin->id, $admin->name, $admin->role, 'auth', $action, $label);
    }
}
