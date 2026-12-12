<?php

declare(strict_types=1);

namespace Tests\Feature\Database;

use App\Models\Admin;
use App\Models\AssistanceProgram;
use App\Models\AssistanceSubmission;
use App\Models\Citizen;
use App\Models\Disbursement;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsRegions;
use Tests\TestCase;

final class DataConstraintsTest extends TestCase
{
    use RefreshDatabase;
    use SeedsRegions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRegions();
    }

    public function test_second_disbursement_for_same_submission_is_rejected(): void
    {
        [$admin, $program, $citizen, $submission] = $this->seedSubmission();

        $make = fn (string $reference): array => [
            'submission_id' => $submission->id,
            'program_id' => $program->id,
            'citizen_id' => $citizen->id,
            'amount' => 500000,
            'disbursed_at' => now()->toDateString(),
            'method' => 'village_cash',
            'reference_number' => $reference,
            'disbursed_by' => $admin->id,
        ];

        Disbursement::query()->create($make('REF-ONE-001'));

        $this->expectException(QueryException::class);
        Disbursement::query()->create($make('REF-TWO-002'));
    }

    public function test_invalid_submission_status_is_rejected_by_database(): void
    {
        [, $program, $citizen] = $this->seedSubmission();

        $this->expectException(QueryException::class);

        AssistanceSubmission::query()->create([
            'citizen_id' => $citizen->id,
            'program_id' => $program->id,
            'registration_number' => 'SBN-BADSTATUS',
            'regency_id' => '6301',
            'district_id' => '6301010',
            'village_id' => '6301010001',
            'status' => 'bogus_status',
            'submission_data' => [],
            'disbursement_method' => 'village_cash',
        ]);
    }

    /**
     * @return array{Admin, AssistanceProgram, Citizen, AssistanceSubmission}
     */
    private function seedSubmission(): array
    {
        $admin = Admin::query()->create([
            'nip' => '199001012020011001',
            'name' => 'Constraint Admin',
            'password' => bcrypt('password'),
            'role' => 'super_admin',
            'is_active' => true,
        ]);

        $program = AssistanceProgram::query()->create([
            'name' => 'Constraint Program',
            'description' => 'Deskripsi',
            'status' => 'active',
            'benefit_amount' => 500000,
            'quota_total' => 10,
        ]);

        $citizen = Citizen::query()->create([
            'nik' => '6301010101010999',
            'family_card_number' => '6301010101010998',
            'full_name' => 'Constraint Citizen',
            'whatsapp_number' => '081299999999',
            'pin' => bcrypt('123456'),
            'is_verified' => true,
        ]);

        $submission = AssistanceSubmission::query()->create([
            'citizen_id' => $citizen->id,
            'program_id' => $program->id,
            'registration_number' => 'SBN-CONSTRAINT',
            'regency_id' => '6301',
            'district_id' => '6301010',
            'village_id' => '6301010001',
            'status' => 'validated',
            'submission_data' => [],
            'disbursement_method' => 'village_cash',
        ]);

        return [$admin, $program, $citizen, $submission];
    }
}
