<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Citizen;

use App\Http\Controllers\Controller;
use App\Http\Requests\Citizen\UpdatePinRequest;
use App\Models\ActivityLog;
use App\Models\CitizenRegistrationLog;
use App\Services\CitizenAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Throwable;

final class SecurityController extends Controller
{
    public function __construct(
        private readonly CitizenAuthService $citizenAuthService,
    ) {}

    /**
     * Update PIN for authenticated citizen.
     *
     * Security:
     * - Rate limited by citizen ID
     * - Current PIN must match
     * - Deletes admin registration log (force PIN change flag)
     */
    public function updatePin(UpdatePinRequest $request): JsonResponse
    {
        try {
            $validated = $request->validated();

            $this->citizenAuthService->updatePin(
                $request->user(),
                $validated['current_pin'],
                $validated['new_pin']
            );

            ActivityLog::log(
                'citizen', (string) $request->user()->id, $request->user()->full_name, null,
                'account', 'update_pin', 'Mengubah PIN',
            );

            // Hapus flag force PIN change setelah PIN diganti
            CitizenRegistrationLog::where('citizen_id', $request->user()->id)->delete();

            // Terminate the cookie session too: bearer tokens are revoked by
            // the service, but the HttpOnly session must not survive a PIN
            // change — the citizen logs in again with the new PIN.
            if ($request->hasSession()) {
                Auth::guard('citizen-web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            return response()->json([
                'success' => true,
                'message' => 'PIN berhasil diperbarui. Silakan login ulang.',
            ], 200);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'errors' => $e->errors(),
            ], 422);
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan pada sistem. Silakan coba beberapa saat lagi.',
            ], 500);
        }
    }
}
