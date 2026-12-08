<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Assistance;

use App\Models\AssistanceProgram;
use App\Models\AssistanceSubmission;
use App\Services\Assistance\SubmissionHistoryBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class SubmissionHistoryBuilderTest extends TestCase
{
    use RefreshDatabase;

    private SubmissionHistoryBuilder $builder;

    protected function setUp(): void
    {
        parent::setUp();
        $this->builder = new SubmissionHistoryBuilder;
    }

    public function test_build_groups_by_program_and_orders_timeline_chronologically(): void
    {
        $program = $this->makeProgram('Program Satu');
        $this->makeSubmission($program, 'pending', now()->subDays(2)->toDateTimeString());
        $this->makeSubmission($program, 'validated', now()->subDay()->toDateTimeString());

        $result = $this->builder->build(AssistanceSubmission::query()->get());

        $this->assertCount(1, $result);
        $item = $result->first();
        $this->assertSame($program->id, $item['program_id']);
        $this->assertSame('validated', $item['current_status']);
        $this->assertSame('Disetujui', $item['current_status_label']);
        $this->assertSame(['pending', 'validated', 'evaluation_approved'], array_column($item['timeline'], 'status'));
        $this->assertSame(['Diajukan', 'Disetujui', 'Dilanjutkan'], array_column($item['timeline'], 'label'));
        $this->assertSame(['blue', 'green', 'green'], array_column($item['timeline'], 'color'));
    }

    public function test_build_adds_revoked_node_for_rejected_latest_submission(): void
    {
        $program = $this->makeProgram('Program Dua');
        $this->makeSubmission($program, 'pending', now()->subDays(2)->toDateTimeString());
        $this->makeSubmission($program, 'rejected', now()->subDay()->toDateTimeString());

        $item = $this->builder->build(AssistanceSubmission::query()->get())->first();

        $this->assertSame('evaluation_revoked', $item['timeline'][2]['status']);
        $this->assertSame('Dihentikan', $item['timeline'][2]['label']);
        $this->assertSame('red', $item['timeline'][2]['color']);
    }

    public function test_build_does_not_add_extra_node_for_single_submission(): void
    {
        $program = $this->makeProgram('Program Tiga');
        $this->makeSubmission($program, 'completed', now()->subDay()->toDateTimeString());

        $item = $this->builder->build(AssistanceSubmission::query()->get())->first();

        $this->assertCount(1, $item['timeline']);
        $this->assertSame('Disalurkan', $item['timeline'][0]['label']);
        $this->assertSame('green', $item['timeline'][0]['color']);
    }

    private function makeProgram(string $name): AssistanceProgram
    {
        return AssistanceProgram::query()->create([
            'name' => $name,
            'description' => 'Deskripsi',
            'status' => 'active',
            'is_active' => true,
        ]);
    }

    private function makeSubmission(AssistanceProgram $program, string $status, string $createdAt): AssistanceSubmission
    {
        return AssistanceSubmission::factory()->create([
            'program_id' => $program->id,
            'status' => $status,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);
    }
}
