<?php

declare(strict_types=1);

namespace Tests\Concerns;

use Illuminate\Support\Facades\DB;

trait SeedsRegions
{
    protected function seedRegions(): void
    {
        if (DB::table('provinces')->where('id', '63')->exists()) {
            return;
        }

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
}
