<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Throwable;

final class LogoutController extends Controller
{
    public function __construct(
        private readonly AuthService $authService,
    ) {}

    /**
     * Logout citizen - revoke current token.
     *
     * Middleware auth:api ensures user is authenticated.
     */
    public function __invoke(Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            // Log aktivitas logout
            ActivityLog::log(
                'citizen',
                (string) $user->id,
                $user->full_name,
                null,
                'auth',
                'logout',
                'Logout',
            );

            if ($request->hasSession()) {
                Auth::guard('citizen-web')->logout();
            }

            // Revoke current token
            $this->authService->logout($user);

            return response()->json([
                'success' => true,
                'message' => 'Anda telah keluar dari sistem.',
            ], 200);
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan pada sistem. Silakan coba beberapa saat lagi.',
            ], 500);
        }
    }
}
