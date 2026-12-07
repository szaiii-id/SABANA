<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\Citizen;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Deterministic accounts for the Playwright E2E suite.
 *
 * Run explicitly: php artisan db:seed --class=E2eSeeder
 * Never registered in DatabaseSeeder, and refuses to run in production.
 */
final class E2eSeeder extends Seeder
{
    public const ADMIN_NIP = '198001012026000001';

    public const ADMIN_PASSWORD = 'E2EPass123!';

    public const CITIZEN_NIK = '6301010101010001';

    public const CITIZEN_PIN = '123456';

    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->warn('E2eSeeder tidak dijalankan di production.');

            return;
        }

        Admin::updateOrCreate(
            ['nip' => self::ADMIN_NIP],
            [
                'name' => 'E2E Super Admin',
                'password' => self::ADMIN_PASSWORD,
                'role' => 'super_admin',
                'is_active' => true,
            ],
        );

        Citizen::updateOrCreate(
            ['nik' => self::CITIZEN_NIK],
            [
                'family_card_number' => '6301010101010002',
                'full_name' => 'E2E Citizen',
                'whatsapp_number' => '6281234567890',
                'pin' => Hash::make(self::CITIZEN_PIN),
                'is_verified' => true,
                'temporary_pin' => null,
                'temporary_pin_expired_at' => null,
            ],
        );

        $this->command?->info('Seeded E2E admin and citizen.');
    }
}
