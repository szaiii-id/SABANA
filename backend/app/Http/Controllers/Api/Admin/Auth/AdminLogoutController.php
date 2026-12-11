<?php

namespace App\Http\Controllers\Api\Admin\Auth;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Services\Admin\AdminAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Throwable;

class AdminLogoutController extends Controller
{
    protected AdminAuthService $authService;

    public function __construct(AdminAuthService $authService)
    {
        $this->authService = $authService;
    }

    public function __invoke(Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            if (! $user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak ada sesi aktif.',
                ], 401);
            }

            ActivityLog::log(
                'admin',
                $user->id,
                $user->name,
                $user->role,
                'auth',
                'logout',
                'Logout',
            );

            if ($request->hasSession()) {
                Auth::guard('admin-web')->logout();
            }

            $this->authService->logout($user);

            return response()->json([
                'success' => true,
                'message' => 'Sesi telah berakhir.',
            ], 200);

        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan pada sistem.',
            ], 500);
        }
    }
}
