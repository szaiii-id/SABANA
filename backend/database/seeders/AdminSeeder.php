<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\Regency;
use App\Models\District;
use App\Models\Village;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdminSeeder extends Seeder
{
    private const DEFAULT_PASSWORD = 'SabanaKalsel63!';
    private const KALSEL_CODE = '63';

    private int $nipSequence = 0;

    private array $regencyNames = [
        '6301' => 'Tanah Laut', '6302' => 'Kotabaru', '6303' => 'Banjar',
        '6304' => 'Barito Kuala', '6305' => 'Tapin', '6306' => 'Hulu Sungai Selatan',
        '6307' => 'Hulu Sungai Tengah', '6308' => 'Hulu Sungai Utara', '6309' => 'Tabalong',
        '6310' => 'Tanah Bumbu', '6311' => 'Balangan', '6371' => 'Banjarmasin', '6372' => 'Banjarbaru',
    ];

    private array $regencyAdminNames = [
        'Tanah Laut'           => ['Drs. H. Sukamta, M.Si', 'Hj. Raudatul Jannah, S.Sos', 'M. Arifin, S.STP., M.AP'],
        'Kotabaru'             => ['H. Syarkawi, SE', 'Rahmadi Noor, S.STP', 'Noor Asiah, S.Sos., MM'],
        'Banjar'               => ['H. Gusti Iskandar, S.Sos', 'Drs. M. Yusuf, MM', 'Akhmad Rijani, SE'],
        'Barito Kuala'         => ['H. Zainal Abidin, S.Pd', 'Noor Asiah, S.Sos', 'M. Noor Ifansyah, S.STP'],
        'Tapin'                => ['Drs. H. M. Yusuf, MM', 'Hj. Masliana, S.Pd', 'Siti Rahmah, S.STP'],
        'Hulu Sungai Selatan'  => ['H. Syahrani, S.Sos., M.AP', 'M. Noor Ifansyah, S.STP', 'Norhayati, SE'],
        'Hulu Sungai Tengah'   => ['Drs. H. Fathurrahman', 'Hj. Masliana, S.Pd', 'Rahmawati, SE., MM'],
        'Hulu Sungai Utara'    => ['H. Ahmad Husaini, S.Sos', 'Norhayati, SE', 'Rina Marlina, SE'],
        'Tabalong'             => ['Drs. H. M. Yamin, MM', 'Siti Rahmah, S.STP', 'H. M. Rusli, S.Sos., M.AP'],
        'Tanah Bumbu'          => ['H. M. Rusli, S.Sos., M.AP', 'Rina Marlina, SE', 'Norlaila, S.Sos'],
        'Balangan'             => ['H. Syafruddin, S.Pd., MM', 'Norlaila, S.Sos', 'Drs. H. Sukamta, M.Si'],
        'Banjarmasin'          => ['Drs. H. M. Noor, M.AP', 'Hj. Siti Aminah, S.Sos', 'M. Arifin, S.STP'],
        'Banjarbaru'           => ['H. Gusti M. Yamin, S.STP', 'Rahmawati, SE., MM', 'H. Syarkawi, SE'],
    ];

    public function run(): void
    {
        $totalActive = 0;
        $totalInactive = 0;
        $totalDeleted = 0;

        // 1. SUPER ADMIN
        $status = $this->getRandomStatus();
        $isActive = $status === 'active';
        Admin::updateOrCreate(
            ['nip' => $this->generateNip()],
            [
                'id'         => (string) Str::uuid(),
                'name'       => 'H. Ahmad Fauzi, S.Sos., M.AP',
                'password'   => self::DEFAULT_PASSWORD,
                'role'       => 'super_admin',
                'is_active'  => $isActive,
                'created_at' => now()->subMonths(24),
                'updated_at' => now(),
                'deleted_at' => $status === 'deleted' ? now()->subDays(rand(30, 180)) : null,
            ]
        );
        $status === 'active' ? $totalActive++ : ($status === 'inactive' ? $totalInactive++ : $totalDeleted++);
        $this->command->info('✅ 1 Super Admin');

        // 2. REGENCY ADMIN
        $regencies = Regency::where('province_id', self::KALSEL_CODE)->get();
        $regencyData = [];

        foreach ($regencies as $regency) {
            $shortName = $this->regencyNames[$regency->id] ?? $regency->name;
            $names = $this->regencyAdminNames[$shortName] ?? ['Admin 1', 'Admin 2', 'Admin 3'];

            for ($i = 0; $i < 3; $i++) {
                $status = $this->getRandomStatus();
                $status === 'active' ? $totalActive++ : ($status === 'inactive' ? $totalInactive++ : $totalDeleted++);

                $regencyData[] = [
                    'id'          => (string) Str::uuid(),
                    'nip'         => $this->generateNip(),
                    'name'        => $names[$i],
                    'password'    => bcrypt(self::DEFAULT_PASSWORD),
                    'role'        => 'regency_admin',
                    'regency_id'  => $regency->id,
                    'is_active'   => $status === 'active',
                    'created_at'  => now()->subMonths(rand(6, 24)),
                    'updated_at'  => now(),
                    'deleted_at'  => $status === 'deleted' ? now()->subDays(rand(30, 180)) : null,
                ];
            }
        }

        foreach (array_chunk($regencyData, 500) as $chunk) {
            DB::table('admins')->upsert($chunk, ['nip'], ['id', 'name', 'password', 'role', 'regency_id', 'is_active', 'deleted_at', 'updated_at']);
        }
        $this->command->info('✅ ' . count($regencyData) . ' Regency Admins');

        // 3. DISTRICT ADMIN
        $districts = District::whereHas('regency', function ($q) {
            $q->where('province_id', self::KALSEL_CODE);
        })->get();
        
        $districtData = [];
        
        foreach ($districts as $district) {
            for ($j = 0; $j < 2; $j++) {
                $status = $this->getRandomStatus();
                $status === 'active' ? $totalActive++ : ($status === 'inactive' ? $totalInactive++ : $totalDeleted++);

                $districtData[] = [
                    'id'          => (string) Str::uuid(),
                    'nip'         => $this->generateNip(),
                    'name'        => $this->generateDistrictAdminName(),
                    'password'    => bcrypt(self::DEFAULT_PASSWORD),
                    'role'        => 'district_admin',
                    'regency_id'  => $district->regency_id,
                    'district_id' => $district->id,
                    'is_active'   => $status === 'active',
                    'created_at'  => now()->subMonths(rand(3, 18)),
                    'updated_at'  => now(),
                    'deleted_at'  => $status === 'deleted' ? now()->subDays(rand(30, 270)) : null,
                ];
            }
        }

        foreach (array_chunk($districtData, 500) as $chunk) {
            DB::table('admins')->upsert($chunk, ['nip'], ['id', 'name', 'password', 'role', 'regency_id', 'district_id', 'is_active', 'deleted_at', 'updated_at']);
        }
        $this->command->info('✅ ' . count($districtData) . ' District Admins');

        // 4. VILLAGE OFFICER
        $villages = Village::whereHas('district.regency', function ($q) {
            $q->where('province_id', self::KALSEL_CODE);
        })->get();

        $villageChunks = $villages->chunk(500);
        $totalChunks = ceil(($villages->count() * 2) / 500);
        $chunkNum = 0;

        $bar = $this->command->getOutput()->createProgressBar($villages->count() * 2);
        $bar->start();

        foreach ($villageChunks as $chunk) {
            $villageData = [];
            $chunkNum++;

            foreach ($chunk as $village) {
                for ($k = 0; $k < 2; $k++) {
                    $status = $this->getRandomStatus();
                    $status === 'active' ? $totalActive++ : ($status === 'inactive' ? $totalInactive++ : $totalDeleted++);

                    $villageData[] = [
                        'id'          => (string) Str::uuid(),
                        'nip'         => $this->generateNip(),
                        'name'        => $this->generateVillageOfficerName(),
                        'password'    => bcrypt(self::DEFAULT_PASSWORD),
                        'role'        => 'village_officer',
                        'regency_id'  => $village->district->regency_id ?? null,
                        'district_id' => $village->district_id,
                        'village_id'  => $village->id,
                        'is_active'   => $status === 'active',
                        'created_at'  => now()->subMonths(rand(0, 18)),
                        'updated_at'  => now(),
                        'deleted_at'  => $status === 'deleted' ? now()->subDays(rand(30, 365)) : null,
                    ];
                    $bar->advance();
                }
            }

            if (!empty($villageData)) {
                DB::table('admins')->upsert($villageData, ['nip'], ['id', 'name', 'password', 'role', 'regency_id', 'district_id', 'village_id', 'is_active', 'deleted_at', 'updated_at']);
            }
            $this->command->info("  ↳ Chunk {$chunkNum}/{$totalChunks}");
        }

        $bar->finish();
        $this->command->newLine();
        $this->command->info('✅ ' . ($villages->count() * 2) . ' Village Officers');

        // SUMMARY
        $total = $totalActive + $totalInactive + $totalDeleted;
        $this->command->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
        $this->command->info("🎉 TOTAL ADMIN: {$total}");
        $this->command->info("✅ Aktif: {$totalActive} (" . round($totalActive / $total * 100) . '%)');
        $this->command->info("❌ Nonaktif: {$totalInactive} (" . round($totalInactive / $total * 100) . '%)');
        $this->command->info("🗑️  Soft Deleted: {$totalDeleted} (" . round($totalDeleted / $total * 100) . '%)');
        $this->command->info('🔑 Password: ' . self::DEFAULT_PASSWORD);
        $this->command->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
    }

    private function getRandomStatus(): string
    {
        $rand = rand(1, 100);
        if ($rand <= 85) return 'active';
        if ($rand <= 95) return 'inactive';
        return 'deleted';
    }

    /**
     * Generate NIP 18 digit UNIK menggunakan increment.
     */
    private function generateNip(): string
    {
        $this->nipSequence++;
        $year = rand(1980, 2000);
        $month = str_pad((string) rand(1, 12), 2, '0', STR_PAD_LEFT);
        $date = $year . $month . '01';
        return $date . str_pad((string) $this->nipSequence, 10, '0', STR_PAD_LEFT);
    }

    private function generateDistrictAdminName(): string
    {
        $maleNames = ['Ahmad', 'Muhammad', 'Rahmat', 'Rusdi', 'Junaidi', 'Syarifuddin', 'Arbain', 'Riduan', 'Zainal', 'Hamdani', 'Bahrudin', 'Khairul', 'Samsul', 'Rizky', 'Fauzan'];
        $femaleNames = ['Nor', 'Siti', 'Aisyah', 'Fatimah', 'Masniah', 'Rusmiati', 'Jumiati', 'Norma', 'Rahimah', 'Salmah', 'Mardiah', 'Raudah', 'Rabiatul', 'Maimunah', 'Husnul'];
        $isMale = rand(0, 1);
        $firstName = $isMale ? $maleNames[array_rand($maleNames)] : $femaleNames[array_rand($femaleNames)];
        $title = $isMale ? ['H.', 'Drs.', 'M.', 'A.'][array_rand([0,1,2,3])] : ['Hj.', 'S.', 'N.'][array_rand([0,1,2])];
        $suffix = ['S.Sos', 'SE', 'S.Pd', 'S.STP', 'S.Kom', 'M.AP', 'MM'][array_rand([0,1,2,3,4,5,6])];
        return "{$title} {$firstName}, {$suffix}";
    }

    private function generateVillageOfficerName(): string
    {
        $maleNames = ['Budi', 'Anto', 'Rudi', 'Dodi', 'Hendra', 'Agus', 'Eko', 'Wawan', 'Joko', 'Tono', 'Udin', 'Asep', 'Bambang', 'Dedi', 'Imam'];
        $femaleNames = ['Ani', 'Sari', 'Rina', 'Dewi', 'Lina', 'Wati', 'Yanti', 'Tuti', 'Nani', 'Mega', 'Indah', 'Ratna', 'Putri', 'Lia', 'Dina'];
        $isMale = rand(0, 1);
        $name = $isMale ? $maleNames[array_rand($maleNames)] : $femaleNames[array_rand($femaleNames)];
        $title = $isMale ? ['Bpk.', 'Sdr.'][array_rand([0,1])] : ['Ibu', 'Sdri.'][array_rand([0,1])];
        return "{$title} {$name}";
    }
}