<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Admin;

use App\Models\AssistanceProgram;
use App\Services\Admin\ProgramCache;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Mockery;
use Tests\TestCase;

final class ProgramCacheTest extends TestCase
{
    use RefreshDatabase;

    private ProgramCache $cache;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cache = new ProgramCache;
    }

    public function test_flush_clears_program_and_spk_tags_and_citizen_cache(): void
    {
        $programs = Mockery::mock();
        $programs->shouldReceive('flush')->once();

        $spk = Mockery::mock();
        $spk->shouldReceive('flush')->once();

        Cache::shouldReceive('tags')->with(['programs'])->once()->andReturn($programs);
        Cache::shouldReceive('tags')->with(['spk'])->once()->andReturn($spk);
        Cache::shouldReceive('forget')->with('citizen_active_programs')->once()->andReturn(true);

        $this->cache->flush();

        $this->assertTrue(true);
    }

    public function test_active_ids_returns_only_active_in_date_programs_and_reuses_cache(): void
    {
        Cache::shouldReceive('tags')
            ->with(['programs'])
            ->andReturn(new Repository(new ArrayStore));

        $active = $this->createProgram(['name' => 'Aktif', 'start_date' => now()->subDay(), 'end_date' => now()->addDay()]);
        $this->createProgram(['name' => 'Draft', 'status' => 'draft', 'start_date' => now()->subDay()]);
        $this->createProgram(['name' => 'Kedaluwarsa', 'start_date' => now()->subDays(3), 'end_date' => now()->subDay()]);

        $first = $this->cache->activeIds();
        $this->assertSame([$active->id], $first);

        $this->createProgram(['name' => 'Aktif Baru', 'start_date' => now()->subDay()]);
        $this->assertSame($first, $this->cache->activeIds());
    }

    private function createProgram(array $overrides = []): AssistanceProgram
    {
        return AssistanceProgram::query()->create(array_merge([
            'name' => 'Program Test '.uniqid(),
            'description' => 'Deskripsi',
            'status' => 'active',
            'is_active' => true,
        ], $overrides));
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
