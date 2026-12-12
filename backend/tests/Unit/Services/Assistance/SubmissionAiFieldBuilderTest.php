<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Assistance;

use App\Services\Assistance\SubmissionAiFieldBuilder;
use Tests\TestCase;

final class SubmissionAiFieldBuilderTest extends TestCase
{
    private SubmissionAiFieldBuilder $builder;

    protected function setUp(): void
    {
        parent::setUp();
        $this->builder = new SubmissionAiFieldBuilder;
    }

    public function test_build_maps_criteria_inputs_to_ai_fields(): void
    {
        $submission = (object) [
            'program' => (object) [
                'criteria' => [
                    'inputs' => [
                        ['key' => 'usia', 'label' => 'Usia'],
                        ['key' => 'penghasilan', 'label' => 'Penghasilan'],
                    ],
                ],
            ],
            'submission_data' => ['usia' => 25],
        ];

        $this->assertSame([
            ['label' => 'Usia', 'key' => 'usia', 'value' => 25],
            ['label' => 'Penghasilan', 'key' => 'penghasilan', 'value' => ''],
        ], $this->builder->build($submission));
    }

    public function test_build_returns_empty_array_without_criteria(): void
    {
        $submission = (object) [
            'program' => (object) ['criteria' => null],
            'submission_data' => null,
        ];

        $this->assertSame([], $this->builder->build($submission));
    }
}
