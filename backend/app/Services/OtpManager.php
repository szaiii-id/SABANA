<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Citizen;
use App\Models\OutboxEvent;
use App\Repositories\Contracts\CitizenRepositoryInterface;
use Illuminate\Support\Facades\Hash;

final class OtpManager
{
    public const EXPIRY_MINUTES = 10;

    private const OTP_MIN = 100000;

    private const OTP_MAX = 999999;

    public function __construct(
        private readonly CitizenRepositoryInterface $citizenRepository
    ) {}

    public function generate(): string
    {
        return (string) random_int(self::OTP_MIN, self::OTP_MAX);
    }

    /**
     * Kirim OTP pendaftaran tanpa pengecekan cooldown.
     * Dipakai saat sistem mengirim ulang OTP otomatis.
     */
    public function sendRegistrationOtp(Citizen $citizen): void
    {
        $newOtp = $this->generate();

        $this->citizenRepository->update($citizen->id, [
            'temporary_pin' => Hash::make($newOtp),
            'temporary_pin_expired_at' => now()->addMinutes(self::EXPIRY_MINUTES),
        ]);

        $message = $this->buildOtpMessage($citizen->full_name, $newOtp);
        OutboxEvent::record(OutboxEvent::TYPE_WHATSAPP_SEND, [
            'target' => $citizen->whatsapp_number,
            'message' => $message,
        ], $citizen);
    }

    public function sendResetPinOtp(Citizen $citizen, string $otp): void
    {
        $message = $this->buildResetPinOtpMessage($citizen->full_name, $otp);

        OutboxEvent::record(OutboxEvent::TYPE_WHATSAPP_SEND, [
            'target' => $citizen->whatsapp_number,
            'message' => $message,
        ], $citizen);
    }

    private function buildOtpMessage(string $fullName, string $otp, string $label = 'KIRIM ULANG'): string
    {
        return "*[SABANA KALSEL - {$label}]*\n\n"
            ."Halo {$fullName},\n\n"
            ."Kode verifikasi baru Anda adalah:\n\n"
            ."*{$otp}*\n\n"
            .'Berlaku '.self::EXPIRY_MINUTES." menit.\n"
            .'Jangan berikan kode ini kepada siapa pun.';
    }

    private function buildResetPinOtpMessage(string $fullName, string $otp): string
    {
        return "Hallo {$fullName},\n\n"
            ."PIN sementara Anda untuk reset PIN di aplikasi SABANA:\n\n"
            ."*{$otp}*\n\n"
            .'PIN ini berlaku selama '.self::EXPIRY_MINUTES." menit.\n"
            .'Jangan bagikan PIN ini kepada siapa pun.';
    }
}
