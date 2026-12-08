<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Jobs\SendWhatsAppJob;
use App\Models\AssistanceSubmission;

final class VerificationNotifier
{
    public function send(AssistanceSubmission $submission, string $statusLabel, ?string $notes = null): void
    {
        $message = "*[SABANA KALSEL]*\n\n"
                ."Halo {$submission->citizen->full_name},\n\n"
                ."Pengajuan Anda dengan nomor *{$submission->registration_number}* telah *{$statusLabel}*.\n\n";

        if ($notes) {
            $message .= "Catatan: {$notes}\n\n";
        }

        $message .= 'Silakan cek aplikasi SABANA untuk informasi lebih lanjut.';

        SendWhatsAppJob::dispatch($submission->citizen->whatsapp_number, $message);
    }
}
