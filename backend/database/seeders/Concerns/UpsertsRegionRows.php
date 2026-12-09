<?php

declare(strict_types=1);

namespace Database\Seeders\Concerns;

use Illuminate\Support\Facades\DB;

trait UpsertsRegionRows
{
    /**
     * Upsert baris wilayah agar seeder bisa dijalankan ulang tanpa duplicate key.
     *
     * @param  array<int, array<string, mixed>>  $rows
     */
    protected function upsertRegionRows(string $table, array $rows, int $chunkSize = 1000): void
    {
        foreach (array_chunk($rows, $chunkSize) as $chunk) {
            $columns = array_values(array_diff(array_keys($chunk[0]), ['id']));

            DB::table($table)->upsert($chunk, ['id'], $columns);
        }
    }
}
