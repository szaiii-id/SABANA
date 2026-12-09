<?php

namespace App\Services\Assistance;

use App\Exceptions\SubmissionException;
use App\Models\AssistanceSubmission;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;

class AssistanceExportService
{
    public function generateReceiptPdf(string $id, string $citizenId)
    {
        $submission = AssistanceSubmission::with([
            'citizen',
            'program',
            'evidences',
            'regency.province',
            'regency',
            'district',
            'village',
            'verifications',
        ])
            ->whereKey($id)
            ->where('citizen_id', $citizenId)
            ->first();

        if (! $submission) {
            throw new SubmissionException('Data pengajuan tidak ditemukan.', 404);
        }

        if ($submission->status === 'needs_revision') {
            throw new SubmissionException('Tidak dapat download PDF. Silakan lengkapi perbaikan terlebih dahulu.', 403);
        }

        $data = [
            'title' => 'BUKTI PENDAFTARAN SABANA',
            'date' => Carbon::now()->format('d/m/Y H:i').' WITA',
            'submission' => $submission,
        ];

        $pdf = Pdf::loadView('pdf.assistance_receipt', $data);

        $pdf->setPaper('a4', 'portrait');

        return $pdf;
    }
}
