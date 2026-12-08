<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Admin;

use App\Jobs\SendWhatsAppJob;
use App\Models\AssistanceSubmission;
use App\Models\Citizen;
use App\Services\Admin\VerificationNotifier;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

final class VerificationNotifierTest extends TestCase
{
    private VerificationNotifier $notifier;

    protected function setUp(): void
    {
        parent::setUp();
        Bus::fake();
        $this->notifier = new VerificationNotifier;
    }

    public function test_send_dispatches_whatsapp_job_without_notes(): void
    {
        $submission = $this->makeSubmission();

        $this->notifier->send($submission, 'DISETUJUI');

        Bus::assertDispatched(SendWhatsAppJob::class, function (SendWhatsAppJob $job): bool {
            return $job->target === '081234567890'
                && $job->message === "*[SABANA KALSEL]*\n\n"
                    ."Halo Test Citizen,\n\n"
                    ."Pengajuan Anda dengan nomor *SBN-ABC12345* telah *DISETUJUI*.\n\n"
                    .'Silakan cek aplikasi SABANA untuk informasi lebih lanjut.';
        });
    }

    public function test_send_includes_notes_when_present(): void
    {
        $submission = $this->makeSubmission();

        $this->notifier->send($submission, 'DITOLAK', 'Data tidak lengkap');

        Bus::assertDispatched(SendWhatsAppJob::class, function (SendWhatsAppJob $job): bool {
            return str_contains($job->message, "Catatan: Data tidak lengkap\n\n")
                && str_contains($job->message, 'telah *DITOLAK*.');
        });
    }

    private function makeSubmission(): AssistanceSubmission
    {
        $citizen = new Citizen;
        $citizen->full_name = 'Test Citizen';
        $citizen->whatsapp_number = '081234567890';

        $submission = new AssistanceSubmission;
        $submission->registration_number = 'SBN-ABC12345';
        $submission->setRelation('citizen', $citizen);

        return $submission;
    }
}
