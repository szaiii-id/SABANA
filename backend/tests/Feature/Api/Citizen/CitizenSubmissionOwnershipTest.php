<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Citizen;

use App\Models\AssistanceProgram;
use App\Models\AssistanceSubmission;
use App\Models\Citizen;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\SeedsRegions;
use Tests\TestCase;

final class CitizenSubmissionOwnershipTest extends TestCase
{
    use RefreshDatabase;
    use SeedsRegions;

    private Citizen $owner;

    private Citizen $other;

    private AssistanceProgram $program;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRegions();

        Bus::fake();

        $this->owner = $this->makeCitizen('1111111111111111');
        $this->other = $this->makeCitizen('2222222222222222');

        $this->program = AssistanceProgram::query()->create([
            'name' => 'Program Ownership '.uniqid(),
            'description' => 'Deskripsi',
            'start_date' => now()->subDay(),
            'end_date' => now()->addDays(30),
            'quota_total' => 100,
            'benefit_amount' => 500000,
            'status' => 'active',
        ]);

        Sanctum::actingAs($this->owner, ['*'], 'api');
    }

    private function makeCitizen(string $nik): Citizen
    {
        return Citizen::query()->create([
            'nik' => $nik,
            'family_card_number' => $nik,
            'full_name' => 'Citizen '.$nik,
            'whatsapp_number' => '0812'.substr($nik, -8),
            'pin' => bcrypt('123456'),
            'is_verified' => true,
        ]);
    }

    private function makeSubmission(Citizen $citizen, string $suffix): AssistanceSubmission
    {
        return AssistanceSubmission::query()->create([
            'citizen_id' => $citizen->id,
            'program_id' => $this->program->id,
            'registration_number' => 'SBN-'.$suffix,
            'regency_id' => '6301',
            'district_id' => '6301010',
            'village_id' => '6301010001',
            'status' => 'pending',
            'submission_data' => ['usia' => 30],
            'disbursement_method' => 'bpd_transfer',
        ]);
    }

    public function test_owner_can_view_own_submission_by_id(): void
    {
        $submission = $this->makeSubmission($this->owner, 'OWNER001');

        $this->getJson("/api/v1/citizen/assistance/submissions/{$submission->id}")
            ->assertStatus(200)
            ->assertJsonPath('success', true);
    }

    public function test_citizen_cannot_view_other_citizen_submission_by_id(): void
    {
        $submission = $this->makeSubmission($this->other, 'OTHER001');

        $this->getJson("/api/v1/citizen/assistance/submissions/{$submission->id}")
            ->assertStatus(404);
    }

    public function test_citizen_cannot_view_other_citizen_submission_by_registration_number(): void
    {
        $submission = $this->makeSubmission($this->other, 'OTHER002');

        $this->getJson("/api/v1/citizen/assistance/{$submission->registration_number}")
            ->assertStatus(404);
    }

    public function test_citizen_cannot_update_other_citizen_submission(): void
    {
        $submission = $this->makeSubmission($this->other, 'OTHER003');

        $this->putJson("/api/v1/citizen/assistance/submissions/{$submission->id}", [
            'regency_id' => '6302',
            'district_id' => '6302010',
            'village_id' => '6302010001',
            'disbursement_method' => 'village_cash',
        ])->assertStatus(404);

        $this->assertSame('pending', $submission->fresh()->status);
        $this->assertSame('6301', $submission->fresh()->regency_id);
    }

    public function test_citizen_cannot_download_other_citizen_receipt(): void
    {
        $submission = $this->makeSubmission($this->other, 'OTHER004');

        $this->getJson("/api/v1/citizen/assistance/submissions/{$submission->id}/download")
            ->assertStatus(404);
    }

    public function test_citizen_cannot_cancel_other_citizen_submission(): void
    {
        $submission = $this->makeSubmission($this->other, 'OTHER005');

        $this->deleteJson("/api/v1/citizen/assistance/{$submission->registration_number}")
            ->assertStatus(404);

        $this->assertNotNull($submission->fresh());
    }
}
