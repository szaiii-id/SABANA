<?php

declare(strict_types=1);

namespace App\Services\Assistance;

final class SubmissionAiFieldBuilder
{
    public function build($submission): array
    {
        $criteria = $submission->program->criteria ?? [];
        $inputs = $criteria['inputs'] ?? [];
        $submissionData = $submission->submission_data ?? [];

        $fields = [];

        foreach ($inputs as $input) {
            $fields[] = [
                'label' => $input['label'],
                'key' => $input['key'],
                'value' => $submissionData[$input['key']] ?? '',
            ];
        }

        return $fields;
    }
}
