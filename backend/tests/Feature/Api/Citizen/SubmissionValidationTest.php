<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Citizen;

use App\Models\AssistanceProgram;
use App\Models\AssistanceSubmission;
use App\Models\Citizen;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class SubmissionValidationTest extends TestCase
{
    use RefreshDatabase;

    private Citizen $citizen;

    private AssistanceProgram $program;

    protected function setUp(): void
    {
        parent::setUp();

        Bus::fake();
        $this->seedRegions();

        $this->citizen = Citizen::query()->create([
            'nik' => '6301010101010001',
            'family_card_number' => '6301010101010002',
            'full_name' => 'Citizen Valid',
            'whatsapp_number' => '081234567890',
            'pin' => bcrypt('123456'),
            'is_verified' => true,
        ]);

        $this->program = AssistanceProgram::query()->create([
            'name' => 'Program Validasi '.uniqid(),
            'description' => 'Deskripsi',
            'start_date' => now()->subDay(),
            'end_date' => now()->addDays(30),
            'quota_total' => 100,
            'benefit_amount' => 500000,
            'status' => 'active',
            'criteria' => ['inputs' => []],
        ]);

        Sanctum::actingAs($this->citizen, ['*'], 'api');
    }

    private function seedRegions(): void
    {
        DB::table('provinces')->insert(['id' => '63', 'name' => 'Kalimantan Selatan']);
        DB::table('regencies')->insert([
            ['id' => '6301', 'province_id' => '63', 'name' => 'Tanah Laut'],
            ['id' => '6302', 'province_id' => '63', 'name' => 'Kotabaru'],
        ]);
        DB::table('districts')->insert([
            ['id' => '6301010', 'regency_id' => '6301', 'name' => 'Pelaihari'],
            ['id' => '6302010', 'regency_id' => '6302', 'name' => 'Pulau Laut Utara'],
        ]);
        DB::table('villages')->insert([
            ['id' => '6301010001', 'district_id' => '6301010', 'name' => 'Pelaihari'],
            ['id' => '6302010001', 'district_id' => '6302010', 'name' => 'Kotabaru'],
        ]);
    }

    private function makeSubmission(): AssistanceSubmission
    {
        return AssistanceSubmission::query()->create([
            'citizen_id' => $this->citizen->id,
            'program_id' => $this->program->id,
            'registration_number' => 'SBN-VALID'.strtoupper(substr(uniqid(), -4)),
            'regency_id' => '6301',
            'district_id' => '6301010',
            'village_id' => '6301010001',
            'status' => 'needs_revision',
            'submission_data' => [],
            'disbursement_method' => 'bpd_transfer',
        ]);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'regency_id' => '6301',
            'district_id' => '6301010',
            'village_id' => '6301010001',
            'disbursement_method' => 'bpd_transfer',
            'bank_account_number' => '1234567890',
        ], $overrides);
    }

    public function test_store_rejects_unknown_regency(): void
    {
        $this->postJson('/api/v1/citizen/assistance/submit', $this->payload([
            'program_id' => $this->program->id,
            'regency_id' => '9999',
        ]))->assertStatus(422)->assertJsonValidationErrors(['regency_id']);
    }

    public function test_store_rejects_mismatched_region_hierarchy(): void
    {
        $this->postJson('/api/v1/citizen/assistance/submit', $this->payload([
            'program_id' => $this->program->id,
            'regency_id' => '6301',
            'district_id' => '6302010',
            'village_id' => '6302010001',
        ]))->assertStatus(422)->assertJsonValidationErrors(['district_id']);
    }

    public function test_store_rejects_executable_file_upload(): void
    {
        $this->postJson('/api/v1/citizen/assistance/submit', $this->payload([
            'program_id' => $this->program->id,
            'ktp' => UploadedFile::fake()->create('shell.php', 10, 'application/x-php'),
        ]))->assertStatus(422)->assertJsonValidationErrors(['ktp']);
    }

    public function test_update_requires_region_fields_and_valid_method(): void
    {
        $submission = $this->makeSubmission();

        $this->putJson("/api/v1/citizen/assistance/submissions/{$submission->id}", [
            'regency_id' => '6301',
            'district_id' => '6301010',
            'village_id' => '6301010001',
            'disbursement_method' => 'cash',
        ])->assertStatus(422)->assertJsonValidationErrors(['disbursement_method']);
    }

    public function test_update_rejects_mismatched_region_hierarchy(): void
    {
        $submission = $this->makeSubmission();

        $this->putJson("/api/v1/citizen/assistance/submissions/{$submission->id}", $this->payload([
            'regency_id' => '6301',
            'district_id' => '6302010',
            'village_id' => '6302010001',
        ]))->assertStatus(422)->assertJsonValidationErrors(['district_id']);
    }

    public function test_update_rejects_executable_file_upload(): void
    {
        $submission = $this->makeSubmission();

        $this->putJson("/api/v1/citizen/assistance/submissions/{$submission->id}", $this->payload([
            'ktp' => UploadedFile::fake()->create('shell.php', 10, 'application/x-php'),
        ]))->assertStatus(422)->assertJsonValidationErrors(['ktp']);
    }
}
