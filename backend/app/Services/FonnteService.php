<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FonnteService
{
    public function sendMessage(string $target, string $message): bool
    {
        if (trim($target) === '') {
            Log::warning('Fonnte: empty target rejected');

            return false;
        }

        // Anti-spam guard: outside production nothing is really sent unless
        // the target is the single allowlisted test number. Local/test runs
        // (seeders, factories, OTP unit flows) must never deliver WhatsApp
        // messages to strangers' numbers or repeat-send to anyone.
        if (config('app.env') !== 'production' && $target !== config('services.fonnte.test_target')) {
            Log::info('Fonnte WA suppressed outside production', [
                'target' => $target,
                'allowlisted' => config('services.fonnte.test_target') ?: null,
            ]);

            return true;
        }

        $token = config('services.fonnte.token');

        try {
            // Bounded timeout: an unreachable/slow WhatsApp API must never
            // hang the calling request (under the sync queue this runs
            // inline during citizen submissions, whose clients time out
            // at 30s).
            $response = Http::timeout(10)->withHeaders([
                'Authorization' => $token,
            ])->post('https://api.fonnte.com/send', [
                'target' => $target,
                'message' => $message,
                'countryCode' => '62',
            ]);

            if ($response->successful()) {
                $body = $response->json();
                $state = $body['state'] ?? null;

                if ($state === false || $state === 0 || $state === '0') {
                    Log::warning('Fonnte: Message rejected by WhatsApp', [
                        'target' => $target,
                        'state' => $state,
                    ]);

                    return false;
                }

                return true;
            }

            Log::error('Fonnte: HTTP request failed', [
                'target' => $target,
                'status' => $response->status(),
            ]);

            return false;
        } catch (\Exception $e) {
            Log::error('FonnteService error', [
                'target' => $target,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }
}
