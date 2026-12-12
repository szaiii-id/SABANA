<?php

declare(strict_types=1);

namespace Tests\Feature\Seeders;

use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\Concerns\SeedsRegions;
use Tests\TestCase;

final class AdminSeederTest extends TestCase
{
    use RefreshDatabase;
    use SeedsRegions;

    public function test_seeder_creates_the_expected_admin_slots(): void
    {
        $this->seedRegions();

        $this->seed(AdminSeeder::class);

        $this->assertSame(1, DB::table('admins')->where('role', 'super_admin')->count());
        $this->assertSame(6, DB::table('admins')->where('role', 'regency_admin')->count());
        $this->assertSame(6, DB::table('admins')->where('role', 'district_admin')->count());
        $this->assertSame(6, DB::table('admins')->where('role', 'village_officer')->count());

        foreach (['6301010001', '6301020001', '6302010001'] as $villageId) {
            $this->assertSame(
                2,
                DB::table('admins')->where('role', 'village_officer')->where('village_id', $villageId)->count(),
                "Village {$villageId} should have exactly two officers.",
            );
        }
    }

    public function test_seeder_is_idempotent(): void
    {
        $this->seedRegions();
        $this->seed(AdminSeeder::class);

        $first = DB::table('admins')->orderBy('id')->pluck('nip', 'id')->all();

        $this->seed(AdminSeeder::class);

        $this->assertSame($first, DB::table('admins')->orderBy('id')->pluck('nip', 'id')->all());
    }

    public function test_generated_admins_share_a_single_password_hash(): void
    {
        $this->seedRegions();

        $this->seed(AdminSeeder::class);

        $hashes = DB::table('admins')
            ->whereIn('role', ['regency_admin', 'district_admin', 'village_officer'])
            ->distinct()
            ->pluck('password');

        $this->assertCount(1, $hashes);
        $this->assertTrue(Hash::check(AdminSeeder::DEFAULT_PASSWORD, (string) $hashes->first()));
    }

    public function test_nips_are_unique_and_eighteen_digits(): void
    {
        $this->seedRegions();

        $this->seed(AdminSeeder::class);

        $nips = DB::table('admins')->pluck('nip')->all();

        $this->assertCount(count(array_unique($nips)), $nips);

        foreach ($nips as $nip) {
            $this->assertMatchesRegularExpression('/^\d{18}$/', (string) $nip);
        }
    }

    public function test_is_complete_reflects_seeded_state(): void
    {
        $this->seedRegions();

        $this->assertFalse(AdminSeeder::isComplete());

        $this->seed(AdminSeeder::class);

        $this->assertTrue(AdminSeeder::isComplete());

        $missingNip = DB::table('admins')->where('role', 'village_officer')->value('nip');

        DB::table('admins')->where('nip', $missingNip)->delete();

        $this->assertFalse(AdminSeeder::isComplete());
    }

    public function test_seeder_restores_a_soft_deleted_super_admin_instead_of_failing(): void
    {
        $this->seedRegions();

        DB::table('admins')->insert([
            'id' => (string) Str::uuid(),
            'nip' => '199001012020011001',
            'name' => 'Legacy Super Admin',
            'password' => Hash::make(AdminSeeder::DEFAULT_PASSWORD),
            'role' => 'super_admin',
            'is_active' => false,
            'created_at' => now(),
            'updated_at' => now(),
            'deleted_at' => now()->subDay(),
        ]);

        $this->assertFalse(AdminSeeder::isComplete());

        $this->seed(AdminSeeder::class);

        $this->assertSame(1, DB::table('admins')->where('nip', '199001012020011001')->count());
        $this->assertSame(1, DB::table('admins')->where('role', 'super_admin')->whereNull('deleted_at')->count());
    }
}
