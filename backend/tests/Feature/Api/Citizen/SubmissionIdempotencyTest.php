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

final class SubmissionIdempotencyTest extends TestCase
{
    use RefreshDatabase;
    use SeedsRegions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRegions();
        Bus::fake();

        $citizen = Citizen::query()->create([
            'nik' => '6301010101010001',
            'family_card_number' => '6301010101010002',
            'full_name' => 'Idempotent Citizen',
            'whatsapp_number' => '081234567890',
            'pin' => bcrypt('123456'),
            'is_verified' => true,
        ]);

        Sanctum::actingAs($citizen, ['*'], 'api');
    }

    public function test_same_idempotency_key_creates_only_one_submission(): void
    {
        $firstProgram = AssistanceProgram::query()->create([
            'name' => 'Idempotent Program A '.uniqid(),
            'description' => 'Deskripsi',
            'status' => 'active',
            'start_date' => now()->subDay(),
            'end_date' => now()->addDay(),
            'quota_total' => 100,
            'benefit_amount' => 500000,
            'criteria' => ['inputs' => []],
        ]);

        $secondProgram = AssistanceProgram::query()->create([
            'name' => 'Idempotent Program B '.uniqid(),
            'description' => 'Deskripsi',
            'status' => 'active',
            'start_date' => now()->subDay(),
            'end_date' => now()->addDay(),
            'quota_total' => 100,
            'benefit_amount' => 500000,
            'criteria' => ['inputs' => []],
        ]);

        $headers = ['X-Idempotency-Key' => 'idem-e2e-12345'];

        $this->postJson(
            '/api/v1/citizen/assistance/submit',
            $this->payload($firstProgram->id),
            $headers
        )->assertStatus(201);

        // Same key, different program: this proves the idempotency guard
        // (not the per-program duplicate rule) rejected the retry.
        $this->postJson(
            '/api/v1/citizen/assistance/submit',
            $this->payload($secondProgram->id),
            $headers
        )
            ->assertStatus(422)
            ->assertJsonPath('message', 'Pengajuan sedang diproses. Harap tunggu sebentar.');

        $this->assertSame(
            1,
            AssistanceSubmission::query()->where('program_id', $firstProgram->id)->count()
        );
        $this->assertSame(
            0,
            AssistanceSubmission::query()->where('program_id', $secondProgram->id)->count()
        );
    }

    private function payload(string $programId): array
    {
        return [
            'program_id' => $programId,
            'regency_id' => '6301',
            'district_id' => '6301010',
            'village_id' => '6301010001',
            'disbursement_method' => 'village_cash',
        ];
    }
}
