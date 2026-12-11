<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\SearchEngineInterface;
use App\Exceptions\DomainException;
use App\Models\Citizen;
use App\Models\OutboxEvent;
use App\Repositories\Contracts\CitizenRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

final class CitizenService
{
    private const OTP_EXPIRY_MINUTES = 10;

    private const OTP_LENGTH = 6;

    private const OTP_MIN = 100000;

    private const OTP_MAX = 999999;

    public function __construct(
        private readonly CitizenRepositoryInterface $citizenRepository,
        private readonly SearchEngineInterface $elasticsearch,
    ) {}

    /**
     * Register a new citizen or re-register an unverified one.
     *
     * Flow:
     * 1. Lock row by NIK (prevents race condition)
     * 2. Validate state (verified / OTP still active)
     * 3. Create or update citizen
     * 4. Commit transaction
     * 5. Dispatch async jobs (WhatsApp + Elasticsearch indexing)
     *
     * @param  array<string, string>  $data  Validated request data
     *
     * @throws Exception
     */
    public function registerCitizen(array $data): Citizen
    {
        $plainOtp = $this->generateOtp();
        $hashedPin = Hash::make($data['pin']);
        $hashedOtp = Hash::make($plainOtp);
        $otpExpiry = now()->addMinutes(self::OTP_EXPIRY_MINUTES);

        $citizen = DB::transaction(function () use ($data, $plainOtp, $hashedPin, $hashedOtp, $otpExpiry) {
            $existingCitizen = $this->citizenRepository->findByNikWithLock($data['nik']);

            if ($existingCitizen) {
                $this->validateExistingCitizen($existingCitizen);

                $this->reRegisterExpiredCitizen($existingCitizen, $data, $hashedPin, $hashedOtp, $otpExpiry);

                $refreshed = $existingCitizen->refresh();

                OutboxEvent::record(OutboxEvent::TYPE_WHATSAPP_SEND, [
                    'target' => $refreshed->whatsapp_number,
                    'message' => $this->buildOtpMessage($refreshed->full_name, $plainOtp),
                ], $refreshed);
                OutboxEvent::record(OutboxEvent::TYPE_CITIZEN_INDEX, [
                    'citizen_id' => $refreshed->id,
                ], $refreshed);

                return $refreshed;
            }

            $created = $this->createNewCitizen($data, $hashedPin, $hashedOtp, $otpExpiry);

            OutboxEvent::record(OutboxEvent::TYPE_WHATSAPP_SEND, [
                'target' => $created->whatsapp_number,
                'message' => $this->buildOtpMessage($created->full_name, $plainOtp),
            ], $created);
            OutboxEvent::record(OutboxEvent::TYPE_CITIZEN_INDEX, [
                'citizen_id' => $created->id,
            ], $created);

            return $created;
        });

        return $citizen;
    }

    /**
     * Get non-sensitive prefill hints for an unverified citizen.
     *
     * Only the requested NIK and a masked WhatsApp number are returned.
     * Name, KK and the full WhatsApp number must never be exposed here:
     * NIKs are enumerable and this endpoint is unauthenticated.
     *
     * @return array{nik: string, whatsapp_number_masked: ?string}
     */
    public function getRegistrationData(string $nik): array
    {
        $citizen = $this->citizenRepository->findByNik($nik);

        return [
            'nik' => $nik,
            'whatsapp_number_masked' => $citizen && ! $citizen->is_verified
                ? $this->maskWhatsapp($citizen->whatsapp_number)
                : null,
        ];
    }

    // ===== PRIVATE HELPERS =====

    private function generateOtp(): string
    {
        return (string) random_int(self::OTP_MIN, self::OTP_MAX);
    }

    private function validateExistingCitizen(Citizen $citizen): void
    {
        if ($citizen->is_verified) {
            throw new DomainException(
                'NIK ini sudah terdaftar. Gunakan fitur Lupa PIN jika Anda pemilik akun.'
            );
        }

        if (! $this->citizenRepository->isOtpExpired($citizen)) {
            $waitSeconds = (int) now()->diffInSeconds($citizen->temporary_pin_expired_at);

            if ($waitSeconds > 60) {
                $waitMinutes = (int) ceil($waitSeconds / 60);
                $waitMessage = "{$waitMinutes} menit";
            } else {
                $waitMessage = "{$waitSeconds} detik";
            }

            throw new DomainException(
                "Kode verifikasi masih berlaku. Cek WhatsApp Anda atau tunggu {$waitMessage} untuk kirim ulang."
            );
        }
    }

    private function reRegisterExpiredCitizen(
        Citizen $citizen,
        array $data,
        string $hashedPin,
        string $hashedOtp,
        $otpExpiry
    ): void {
        // Prove knowledge of the registered identity before allowing the
        // contact number (and therefore the account) to be taken over.
        if (! $this->identityMatches($citizen, $data)) {
            Log::warning('Citizen re-registration identity mismatch', [
                'nik' => $data['nik'],
                'ip' => request()->ip(),
            ]);

            throw new DomainException('Data identitas tidak cocok dengan data pendaftaran sebelumnya.');
        }

        Log::info('Citizen re-registration', [
            'nik' => $data['nik'],
            'old_whatsapp' => $this->maskWhatsapp($citizen->whatsapp_number),
            'new_whatsapp' => $this->maskWhatsapp($data['whatsapp_number']),
            'reason' => 'OTP expired, contact number corrected',
        ]);

        // Identity fields are intentionally not overwritten.
        $this->citizenRepository->update($citizen->id, [
            'whatsapp_number' => $data['whatsapp_number'],
            'pin' => $hashedPin,
            'temporary_pin' => $hashedOtp,
            'temporary_pin_expired_at' => $otpExpiry,
        ]);
    }

    private function identityMatches(Citizen $citizen, array $data): bool
    {
        $normalizeName = static fn (string $value): string => mb_strtoupper(
            preg_replace('/\s+/', ' ', trim($value)) ?? ''
        );

        $submittedKk = preg_replace('/\D/', '', (string) $data['family_card_number']);

        return $submittedKk === $citizen->family_card_number
            && $normalizeName((string) $data['full_name']) === $normalizeName($citizen->full_name);
    }

    private function maskWhatsapp(string $number): string
    {
        $length = strlen($number);

        if ($length <= 8) {
            return str_repeat('*', max(0, $length - 4)).substr($number, -4);
        }

        return substr($number, 0, 4).'****'.substr($number, -4);
    }

    private function createNewCitizen(
        array $data,
        string $hashedPin,
        string $hashedOtp,
        $otpExpiry
    ): Citizen {
        return $this->citizenRepository->create([
            'nik' => $data['nik'],
            'family_card_number' => $data['family_card_number'],
            'full_name' => $data['full_name'],
            'whatsapp_number' => $data['whatsapp_number'],
            'pin' => $hashedPin,
            'temporary_pin' => $hashedOtp,
            'temporary_pin_expired_at' => $otpExpiry,
            'is_verified' => false,
        ]);
    }

    private function buildOtpMessage(string $fullName, string $plainOtp): string
    {
        return "*[SABANA KALSEL]*\n\n"
            ."Halo {$fullName},\n\n"
            ."Kode verifikasi akun Anda adalah:\n\n"
            ."*{$plainOtp}*\n\n"
            .'Kode berlaku '.self::OTP_EXPIRY_MINUTES.' menit. Jangan berikan kode ini kepada siapa pun.';
    }
}
