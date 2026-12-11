<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Admin;

use App\Models\AssistanceSubmission;
use App\Models\Citizen;
use App\Models\OutboxEvent;
use App\Services\Admin\VerificationNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class VerificationNotifierTest extends TestCase
{
    use RefreshDatabase;

    private VerificationNotifier $notifier;

    protected function setUp(): void
    {
        parent::setUp();
        $this->notifier = new VerificationNotifier;
    }

    public function test_send_records_whatsapp_outbox_event_without_notes(): void
    {
        $submission = $this->makeSubmission();

        $this->notifier->send($submission, 'DISETUJUI');

        $event = OutboxEvent::query()->where('aggregate_id', $submission->id)->latest('created_at')->firstOrFail();

        $this->assertSame(OutboxEvent::TYPE_WHATSAPP_SEND, $event->event_type);
        $this->assertSame('081234567890', $event->payload['target'] ?? null);
        $this->assertSame(
            "*[SABANA KALSEL]*\n\n"
                ."Halo Test Citizen,\n\n"
                ."Pengajuan Anda dengan nomor *SBN-ABC12345* telah *DISETUJUI*.\n\n"
                .'Silakan cek aplikasi SABANA untuk informasi lebih lanjut.',
            $event->payload['message'] ?? null
        );
    }

    public function test_send_includes_notes_when_present(): void
    {
        $submission = $this->makeSubmission();

        $this->notifier->send($submission, 'DITOLAK', 'Data tidak lengkap');

        $event = OutboxEvent::query()->where('aggregate_id', $submission->id)->latest('created_at')->firstOrFail();

        $this->assertStringContainsString("Catatan: Data tidak lengkap\n\n", $event->payload['message'] ?? '');
        $this->assertStringContainsString('telah *DITOLAK*.', $event->payload['message'] ?? '');
    }

    private function makeSubmission(): AssistanceSubmission
    {
        $citizen = new Citizen;
        $citizen->full_name = 'Test Citizen';
        $citizen->whatsapp_number = '081234567890';

        $submission = new AssistanceSubmission;
        $submission->id = '550e8400-e29b-41d4-a716-446655440000';
        $submission->registration_number = 'SBN-ABC12345';
        $submission->setRelation('citizen', $citizen);

        return $submission;
    }
}
