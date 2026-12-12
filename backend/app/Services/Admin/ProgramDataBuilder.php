<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\AssistanceProgram;
use Illuminate\Support\Str;

final class ProgramDataBuilder
{
    public function generateUniqueSlug(string $name, ?string $excludeId = null): string
    {
        $baseSlug = Str::slug($name);
        $slug = $baseSlug;

        while ($this->slugExists($slug, $excludeId)) {
            $slug = $baseSlug.'-'.bin2hex(random_bytes(3));
        }

        return $slug;
    }

    public function buildAiConfig(array $criteria): ?array
    {
        if (empty($criteria['files'])) {
            return null;
        }

        $aiConfig = [];
        foreach ($criteria['files'] as $file) {
            $aiConfig[$file['key']] = [
                'ocr' => $file['ocr'] ?? false,
                'nlp_match' => $file['nlp_match'] ?? false,
            ];
        }

        return $aiConfig;
    }

    public function isCriteriaChanged(array $oldInputs, array $newInputs): bool
    {
        if (count($oldInputs) !== count($newInputs)) {
            return true;
        }

        $oldIndexed = [];
        foreach ($oldInputs as $input) {
            $oldIndexed[$input['key']] = $input;
        }

        foreach ($newInputs as $newInput) {
            $key = $newInput['key'] ?? '';
            $old = $oldIndexed[$key] ?? null;

            if (! $old) {
                return true;
            }

            if (($newInput['sifat'] ?? 'benefit') !== ($old['sifat'] ?? 'benefit')) {
                return true;
            }

            if (($newInput['type'] ?? 'number') !== ($old['type'] ?? 'number')) {
                return true;
            }

            if (($newInput['weight'] ?? 0) !== ($old['weight'] ?? 0)) {
                return true;
            }

            if (($newInput['ideal_value'] ?? 0) !== ($old['ideal_value'] ?? 0)) {
                return true;
            }
        }

        return false;
    }

    private function slugExists(string $slug, ?string $excludeId): bool
    {
        $query = AssistanceProgram::withTrashed()->where('slug', $slug);

        if ($excludeId !== null) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->exists();
    }
}
