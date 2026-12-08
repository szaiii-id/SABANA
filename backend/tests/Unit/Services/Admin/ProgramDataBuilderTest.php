<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Admin;

use App\Models\AssistanceProgram;
use App\Services\Admin\ProgramDataBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ProgramDataBuilderTest extends TestCase
{
    use RefreshDatabase;

    private ProgramDataBuilder $builder;

    protected function setUp(): void
    {
        parent::setUp();
        $this->builder = new ProgramDataBuilder;
    }

    // ===== AI CONFIG =====

    public function test_build_ai_config_maps_file_flags(): void
    {
        $config = $this->builder->buildAiConfig([
            'files' => [
                ['key' => 'ktp', 'ocr' => true, 'nlp_match' => false],
                ['key' => 'kk', 'nlp_match' => true],
            ],
        ]);

        $this->assertSame([
            'ktp' => ['ocr' => true, 'nlp_match' => false],
            'kk' => ['ocr' => false, 'nlp_match' => true],
        ], $config);
    }

    public function test_build_ai_config_returns_null_without_files(): void
    {
        $this->assertNull($this->builder->buildAiConfig([]));
        $this->assertNull($this->builder->buildAiConfig(['files' => []]));
    }

    // ===== CRITERIA DIFF =====

    public function test_is_criteria_changed_returns_false_for_identical_inputs(): void
    {
        $inputs = [
            ['key' => 'penghasilan', 'sifat' => 'benefit', 'type' => 'number', 'weight' => 5, 'ideal_value' => 100],
            ['key' => 'ktp', 'type' => 'file', 'weight' => 3],
        ];

        $this->assertFalse($this->builder->isCriteriaChanged($inputs, array_reverse($inputs)));
    }

    public function test_is_criteria_changed_detects_count_and_key_changes(): void
    {
        $old = [['key' => 'ktp', 'weight' => 1]];

        $this->assertTrue($this->builder->isCriteriaChanged($old, []));
        $this->assertTrue($this->builder->isCriteriaChanged($old, [['key' => 'kk', 'weight' => 1]]));
    }

    public function test_is_criteria_changed_detects_field_changes(): void
    {
        $old = [['key' => 'ktp', 'sifat' => 'benefit', 'type' => 'number', 'weight' => 1, 'ideal_value' => 10]];

        foreach ([
            ['sifat' => 'cost'],
            ['type' => 'file'],
            ['weight' => 2],
            ['ideal_value' => 20],
        ] as $change) {
            $this->assertTrue(
                $this->builder->isCriteriaChanged($old, [array_merge($old[0], $change)]),
                'Change '.json_encode($change).' must be detected.'
            );
        }
    }

    // ===== SLUG =====

    public function test_generate_unique_slug_appends_suffix_on_collision(): void
    {
        AssistanceProgram::query()->create([
            'name' => 'Bantuan Beras',
            'slug' => 'bantuan-beras',
            'description' => 'Deskripsi',
            'status' => 'draft',
            'is_active' => true,
        ]);

        $slug = $this->builder->generateUniqueSlug('Bantuan Beras');

        $this->assertMatchesRegularExpression('/^bantuan-beras-[0-9a-f]{6}$/', $slug);
    }

    public function test_generate_unique_slug_counts_soft_deleted_programs(): void
    {
        $program = AssistanceProgram::query()->create([
            'name' => 'Bantuan Beras',
            'slug' => 'bantuan-beras',
            'description' => 'Deskripsi',
            'status' => 'draft',
            'is_active' => true,
        ]);
        $program->delete();

        $slug = $this->builder->generateUniqueSlug('Bantuan Beras');

        $this->assertNotSame('bantuan-beras', $slug);
        $this->assertStringStartsWith('bantuan-beras-', $slug);
    }

    public function test_generate_unique_slug_ignores_excluded_id(): void
    {
        $program = AssistanceProgram::query()->create([
            'name' => 'Bantuan Beras',
            'slug' => 'bantuan-beras',
            'description' => 'Deskripsi',
            'status' => 'draft',
            'is_active' => true,
        ]);

        $slug = $this->builder->generateUniqueSlug('Bantuan Beras', $program->id);

        $this->assertSame('bantuan-beras', $slug);
    }
}
