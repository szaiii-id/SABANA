<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Admin;

use App\Models\AssistanceProgram;
use App\Models\AssistanceSubmission;
use App\Models\Citizen;
use App\Services\Admin\VerificationGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class VerificationGuardTest extends TestCase
{
    use RefreshDatabase;

    private VerificationGuard $guard;

    protected function setUp(): void
    {
        parent::setUp();
        $this->guard = new VerificationGuard;
    }

    public function test_validate_status_rejects_missing_submission(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Pengajuan tidak ditemukan.');

        $this->guard->validateStatus(null, 'pending', 'disetujui');
    }

    public function test_validate_status_rejects_wrong_status(): void
    {
        $submission = $this->makeSubmission('validated');

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage("Hanya pengajuan dengan status 'pending' yang bisa disetujui.");

        $this->guard->validateStatus($submission, 'pending', 'disetujui');
    }

    public function test_validate_status_accepts_expected_status(): void
    {
        $this->guard->validateStatus($this->makeSubmission('pending'), 'pending', 'disetujui');

        $this->assertTrue(true);
    }

    public function test_validate_program_active_rejects_program_not_started(): void
    {
        $start = now()->addDay()->startOfDay();
        $submission = $this->makeSubmission('pending', [
            'name' => 'Program Belum Mulai',
            'start_date' => $start,
            'end_date' => null,
        ]);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage("Program 'Program Belum Mulai' belum dimulai. Mulai tanggal: {$start->format('d M Y')}.");

        $this->guard->validateProgramActive($submission);
    }

    public function test_validate_program_active_rejects_ended_program(): void
    {
        $end = now()->subDay()->startOfDay();
        $submission = $this->makeSubmission('pending', [
            'name' => 'Program Selesai',
            'start_date' => now()->subDays(3),
            'end_date' => $end,
        ]);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage("Program 'Program Selesai' sudah berakhir pada: {$end->format('d M Y')}.");

        $this->guard->validateProgramActive($submission);
    }

    public function test_validate_quota_available_rejects_full_quota(): void
    {
        $program = $this->makeProgram(['name' => 'Kuota Penuh', 'quota_total' => 1]);
        $submission = $this->makeSubmissionFor($program, 'pending');
        $this->makeSubmissionFor($program, 'validated');

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage("Kuota program 'Kuota Penuh' sudah terpenuhi (1/1).");

        $this->guard->validateQuotaAvailable($submission);
    }

    public function test_validate_quota_available_skips_null_and_zero_quota(): void
    {
        $this->guard->validateQuotaAvailable($this->makeSubmission('pending', ['quota_total' => null]));
        $this->guard->validateQuotaAvailable($this->makeSubmission('pending', ['quota_total' => 0]));

        $this->assertTrue(true);
    }

    private function makeProgram(array $overrides = []): AssistanceProgram
    {
        return AssistanceProgram::query()->create(array_merge([
            'name' => 'Program Test '.uniqid(),
            'description' => 'Deskripsi',
            'status' => 'active',
            'is_active' => true,
            'start_date' => now()->subDay(),
            'end_date' => now()->addDays(30),
            'quota_total' => 100,
        ], $overrides));
    }

    private function makeSubmission(string $status = 'pending', array $programOverrides = []): AssistanceSubmission
    {
        return $this->makeSubmissionFor($this->makeProgram($programOverrides), $status);
    }

    private function makeSubmissionFor(AssistanceProgram $program, string $status): AssistanceSubmission
    {
        $citizen = Citizen::query()->create([
            'nik' => str_pad((string) mt_rand(1000000000000000, 9999999999999999), 16, '0', STR_PAD_LEFT),
            'family_card_number' => str_pad((string) mt_rand(1000000000000000, 9999999999999999), 16, '0', STR_PAD_LEFT),
            'full_name' => 'Guard Citizen',
            'whatsapp_number' => '0812'.mt_rand(10000000, 99999999),
            'pin' => bcrypt('123456'),
        ]);

        return AssistanceSubmission::query()->create([
            'citizen_id' => $citizen->id,
            'program_id' => $program->id,
            'registration_number' => 'SBN-'.strtoupper(substr(uniqid(), -8)),
            'regency_id' => '6301',
            'district_id' => '6301010',
            'village_id' => '6301010001',
            'status' => $status,
            'submission_data' => [],
            'disbursement_method' => 'bpd_transfer',
        ]);
    }
}
