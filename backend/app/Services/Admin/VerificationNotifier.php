<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\AssistanceSubmission;
use App\Models\OutboxEvent;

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

        OutboxEvent::record(OutboxEvent::TYPE_WHATSAPP_SEND, [
            'target' => $submission->citizen->whatsapp_number,
            'message' => $message,
        ], $submission);
    }
}
