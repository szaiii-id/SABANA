<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\AssistanceProgram;
use App\Models\AssistanceSubmission;
use App\Models\Citizen;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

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

        $citizen = Citizen::updateOrCreate(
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

        RateLimiter::clear('submit-assistance:'.$citizen->id);
        RateLimiter::clear('login:'.$citizen->nik);

        // Each E2E run starts from a clean slate for the deterministic citizen.
        AssistanceSubmission::query()
            ->where('citizen_id', $citizen->id)
            ->get()
            ->each(fn (AssistanceSubmission $submission) => $submission->delete());

        $this->command?->info('Seeded E2E admin and citizen.');

        AssistanceProgram::updateOrCreate(
            ['slug' => 'e2e-program-bantuan'],
            [
                'name' => 'Program Bantuan E2E',
                'description' => 'Program deterministik untuk pengujian alur pengajuan.',
                'status' => 'active',
                'start_date' => now()->subDay(),
                'end_date' => now()->addDays(365),
                'quota_total' => 100,
                'benefit_amount' => 500000,
                'criteria' => [
                    'inputs' => [
                        [
                            'key' => 'usia',
                            'label' => 'Usia',
                            'type' => 'number',
                            'sifat' => 'benefit',
                            'weight' => 100,
                            'ideal_value' => 60,
                        ],
                    ],
                    'documents' => [
                        ['key' => 'ktp', 'label' => 'KTP', 'required' => true],
                    ],
                ],
            ]
        );

        AssistanceProgram::updateOrCreate(
            ['slug' => 'e2e-program-validasi'],
            [
                'name' => 'Program Validasi E2E',
                'description' => 'Program kedua untuk pengujian pesan validasi berkas.',
                'status' => 'active',
                'start_date' => now()->subDay(),
                'end_date' => now()->addDays(365),
                'quota_total' => 100,
                'benefit_amount' => 500000,
                'criteria' => [
                    'inputs' => [
                        [
                            'key' => 'usia',
                            'label' => 'Usia',
                            'type' => 'number',
                            'sifat' => 'benefit',
                            'weight' => 100,
                            'ideal_value' => 60,
                        ],
                    ],
                    'documents' => [
                        ['key' => 'ktp', 'label' => 'KTP', 'required' => true],
                    ],
                ],
            ]
        );
    }
}
