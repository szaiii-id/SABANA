<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Admin;

use App\Models\Admin;
use App\Models\AssistanceProgram;
use App\Models\AssistanceSubmission;
use App\Models\Citizen;
use App\Models\CitizenRegistrationLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class AdminRegionalScopeTest extends TestCase
{
    use RefreshDatabase;

    private AssistanceProgram $program;

    protected function setUp(): void
    {
        parent::setUp();

        Bus::fake();
        $this->seedRegions();

        $this->program = AssistanceProgram::query()->create([
            'name' => 'Program Scope '.uniqid(),
            'description' => 'Deskripsi',
            'start_date' => now()->subDay(),
            'end_date' => now()->addDays(30),
            'quota_total' => 100,
            'benefit_amount' => 500000,
            'status' => 'active',
        ]);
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
            ['id' => '6301020', 'regency_id' => '6301', 'name' => 'Bati-Bati'],
            ['id' => '6302010', 'regency_id' => '6302', 'name' => 'Pulau Laut Utara'],
        ]);

        DB::table('villages')->insert([
            ['id' => '6301010001', 'district_id' => '6301010', 'name' => 'Pelaihari'],
            ['id' => '6301020001', 'district_id' => '6301020', 'name' => 'Bati-Bati'],
            ['id' => '6302010001', 'district_id' => '6302010', 'name' => 'Kotabaru'],
        ]);
    }

    private function makeAdmin(array $attributes): Admin
    {
        $admin = Admin::query()->create(array_merge([
            'nip' => str_pad((string) random_int(100000000000000000, 999999999999999999), 18, '0', STR_PAD_LEFT),
            'name' => 'Admin Scope',
            'password' => bcrypt('password'),
            'role' => 'village_officer',
            'is_active' => true,
        ], $attributes));

        Sanctum::actingAs($admin, ['admin'], 'admin-api');

        return $admin;
    }

    private function makeSubmission(string $regency, string $district, string $village, string $status = 'pending'): AssistanceSubmission
    {
        $citizen = Citizen::query()->create([
            'nik' => str_pad((string) random_int(1000000000000000, 9999999999999999), 16, '0', STR_PAD_LEFT),
            'family_card_number' => str_pad((string) random_int(1000000000000000, 9999999999999999), 16, '0', STR_PAD_LEFT),
            'full_name' => 'Citizen Scope',
            'whatsapp_number' => '0812'.random_int(10000000, 99999999),
            'pin' => bcrypt('123456'),
            'is_verified' => true,
        ]);

        return AssistanceSubmission::query()->create([
            'citizen_id' => $citizen->id,
            'program_id' => $this->program->id,
            'registration_number' => 'SBN-'.strtoupper(substr(uniqid(), -8)),
            'regency_id' => $regency,
            'district_id' => $district,
            'village_id' => $village,
            'status' => $status,
            'submission_data' => ['name' => 'Test'],
            'disbursement_method' => 'bpd_transfer',
        ]);
    }

    private function url(string $path): string
    {
        return '/api/v1/'.config('sabana.portal_prefix').'/'.$path;
    }

    public function test_village_officer_cannot_view_submission_from_another_village(): void
    {
        $this->makeAdmin(['role' => 'village_officer', 'regency_id' => '6301', 'district_id' => '6301010', 'village_id' => '6301010001']);
        $other = $this->makeSubmission('6301', '6301010', '6301020001');

        $this->getJson($this->url("verifications/{$other->id}"))->assertStatus(403);
    }

    public function test_village_officer_can_view_own_village_submission(): void
    {
        $this->makeAdmin(['role' => 'village_officer', 'regency_id' => '6301', 'district_id' => '6301010', 'village_id' => '6301010001']);
        $own = $this->makeSubmission('6301', '6301010', '6301010001');

        $this->getJson($this->url("verifications/{$own->id}"))->assertStatus(200);
    }

    public function test_district_admin_cannot_approve_submission_from_another_district(): void
    {
        $this->makeAdmin(['role' => 'district_admin', 'regency_id' => '6301', 'district_id' => '6301010']);
        $other = $this->makeSubmission('6301', '6301020', '6301020001');

        $this->postJson($this->url("verifications/{$other->id}/approve"))->assertStatus(403);
    }

    public function test_regency_admin_can_approve_submission_in_own_regency(): void
    {
        $this->makeAdmin(['role' => 'regency_admin', 'regency_id' => '6301']);
        $own = $this->makeSubmission('6301', '6301010', '6301010001');

        $this->postJson($this->url("verifications/{$own->id}/approve"))->assertStatus(200);
    }

    public function test_regency_admin_cannot_approve_submission_from_another_regency(): void
    {
        $this->makeAdmin(['role' => 'regency_admin', 'regency_id' => '6301']);
        $other = $this->makeSubmission('6302', '6302010', '6302010001');

        $this->postJson($this->url("verifications/{$other->id}/approve"))->assertStatus(403);
    }

    public function test_regency_admin_cannot_disburse_submission_from_another_regency(): void
    {
        $this->makeAdmin(['role' => 'regency_admin', 'regency_id' => '6301']);
        $other = $this->makeSubmission('6302', '6302010', '6302010001', 'validated');

        $this->postJson($this->url('disbursements'), [
            'submission_id' => $other->id,
        ])->assertStatus(403);
    }

    public function test_regency_admin_cannot_read_other_regency_dashboard(): void
    {
        $this->makeAdmin(['role' => 'regency_admin', 'regency_id' => '6301']);

        $this->getJson($this->url('dashboard/regency/6302/stats'))->assertStatus(403);
    }

    public function test_super_admin_can_access_any_regency_dashboard(): void
    {
        $this->makeAdmin(['role' => 'super_admin']);

        $this->getJson($this->url('dashboard/regency/6302/stats'))->assertStatus(200);
    }

    public function test_village_officer_cannot_view_citizen_registered_by_another_village(): void
    {
        $otherAdmin = $this->makeAdmin([
            'role' => 'village_officer',
            'regency_id' => '6302',
            'district_id' => '6302010',
            'village_id' => '6302010001',
        ]);

        $citizen = Citizen::query()->create([
            'nik' => '6302999999999999',
            'family_card_number' => '6302999999999998',
            'full_name' => 'Warga Desa Lain',
            'whatsapp_number' => '081299999999',
            'pin' => bcrypt('123456'),
            'is_verified' => true,
        ]);

        CitizenRegistrationLog::query()->create([
            'citizen_id' => $citizen->id,
            'admin_id' => $otherAdmin->id,
            'admin_name' => $otherAdmin->name,
            'admin_role' => $otherAdmin->role,
            'action' => 'register_with_pin',
        ]);

        $this->makeAdmin([
            'role' => 'village_officer',
            'regency_id' => '6301',
            'district_id' => '6301010',
            'village_id' => '6301010001',
        ]);

        $this->getJson($this->url("citizen-registration/citizens/{$citizen->id}"))
            ->assertStatus(403);
    }

    public function test_super_admin_can_view_citizen_registered_anywhere(): void
    {
        $otherAdmin = $this->makeAdmin([
            'role' => 'village_officer',
            'regency_id' => '6302',
            'district_id' => '6302010',
            'village_id' => '6302010001',
        ]);

        $citizen = Citizen::query()->create([
            'nik' => '6302999999999990',
            'family_card_number' => '6302999999999991',
            'full_name' => 'Warga Desa Lain',
            'whatsapp_number' => '081299999990',
            'pin' => bcrypt('123456'),
            'is_verified' => true,
        ]);

        CitizenRegistrationLog::query()->create([
            'citizen_id' => $citizen->id,
            'admin_id' => $otherAdmin->id,
            'admin_name' => $otherAdmin->name,
            'admin_role' => $otherAdmin->role,
            'action' => 'register_with_pin',
        ]);

        $this->makeAdmin(['role' => 'super_admin']);

        $this->getJson($this->url("citizen-registration/citizens/{$citizen->id}"))
            ->assertStatus(200);
    }
}
