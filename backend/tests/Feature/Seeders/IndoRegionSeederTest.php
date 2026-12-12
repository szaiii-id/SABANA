<?php

declare(strict_types=1);

namespace Tests\Feature\Seeders;

use Database\Seeders\IndoRegionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class IndoRegionSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_is_idempotent(): void
    {
        $this->seed(IndoRegionSeeder::class);

        $first = $this->regionCounts();

        $this->seed(IndoRegionSeeder::class);

        $this->assertSame($first, $this->regionCounts());
        $this->assertGreaterThan(0, $first['provinces']);
        $this->assertGreaterThan(0, $first['regencies']);
        $this->assertGreaterThan(0, $first['districts']);
        $this->assertGreaterThan(0, $first['villages']);
    }

    /**
     * @return array<string, int>
     */
    private function regionCounts(): array
    {
        $counts = [];
        foreach (['provinces', 'regencies', 'districts', 'villages'] as $table) {
            $counts[$table] = DB::table($table)->count();
        }

        return $counts;
    }
}
