<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Admin;

use App\Models\AssistanceProgram;
use App\Models\AssistanceSubmission;
use App\Models\Citizen;
use App\Services\Admin\VerificationQuotaManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class VerificationQuotaManagerTest extends TestCase
{
    use RefreshDatabase;

    private VerificationQuotaManager $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->manager = new VerificationQuotaManager;
    }

    public function test_close_if_quota_full_closes_active_program(): void
    {
        $program = $this->makeProgram(['quota_total' => 2]);
        $submission = $this->makeSubmission($program, 'validated');
        $this->makeSubmission($program, 'completed');

        $this->manager->closeIfQuotaFull($submission);

        $this->assertSame('closed', $program->fresh()->status);
    }

    public function test_close_if_quota_full_keeps_program_active_below_quota(): void
    {
        $program = $this->makeProgram(['quota_total' => 3]);
        $submission = $this->makeSubmission($program, 'validated');

        $this->manager->closeIfQuotaFull($submission);

        $this->assertSame('active', $program->fresh()->status);
    }

    public function test_reopen_if_quota_available_reopens_closed_program(): void
    {
        $program = $this->makeProgram(['status' => 'closed', 'quota_total' => 2]);
        $submission = $this->makeSubmission($program, 'validated');

        $this->manager->reopenIfQuotaAvailable($submission);

        $this->assertSame('active', $program->fresh()->status);
    }

    public function test_reopen_if_quota_available_keeps_closed_program_when_quota_is_full(): void
    {
        $program = $this->makeProgram(['status' => 'closed', 'quota_total' => 1]);
        $submission = $this->makeSubmission($program, 'completed');

        $this->manager->reopenIfQuotaAvailable($submission);

        $this->assertSame('closed', $program->fresh()->status);
    }

    public function test_quota_manager_skips_null_and_zero_quota(): void
    {
        $noQuota = $this->makeProgram(['quota_total' => null]);
        $zeroQuota = $this->makeProgram(['status' => 'closed', 'quota_total' => 0]);
        $first = $this->makeSubmission($noQuota, 'validated');
        $second = $this->makeSubmission($zeroQuota, 'validated');

        $this->manager->closeIfQuotaFull($first);
        $this->manager->reopenIfQuotaAvailable($second);

        $this->assertSame('active', $noQuota->fresh()->status);
        $this->assertSame('closed', $zeroQuota->fresh()->status);
    }

    public function test_close_if_quota_full_ignores_non_active_program(): void
    {
        $program = $this->makeProgram(['status' => 'draft', 'quota_total' => 1]);
        $submission = $this->makeSubmission($program, 'validated');

        $this->manager->closeIfQuotaFull($submission);

        $this->assertSame('draft', $program->fresh()->status);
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

    private function makeSubmission(AssistanceProgram $program, string $status): AssistanceSubmission
    {
        $citizen = Citizen::query()->create([
            'nik' => str_pad((string) mt_rand(1000000000000000, 9999999999999999), 16, '0', STR_PAD_LEFT),
            'family_card_number' => str_pad((string) mt_rand(1000000000000000, 9999999999999999), 16, '0', STR_PAD_LEFT),
            'full_name' => 'Quota Citizen',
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
