<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Admin;
use App\Jobs\SendWhatsAppJob;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

class CitizenSeeder extends Seeder
{
    private const TOTAL_CITIZENS = 200000;
    private const CHUNK_SIZE = 5000;
    private const KALSEL_CODE = '63';

    private const MODE_SELF_REGISTER = 'self_register';
    private const MODE_ADMIN_WITH_PIN = 'admin_with_pin';
    private const MODE_ADMIN_WITHOUT_PIN = 'admin_without_pin';

    private array $maleFirstNames = [
        'Ahmad', 'Muhammad', 'Rahmat', 'Rusdi', 'Junaidi', 'Syarifuddin', 'Arbain',
        'Riduan', 'Zainal', 'Hamdani', 'Bahrudin', 'Khairul', 'Samsul', 'Rizky',
        'Fauzan', 'Rijani', 'Ifansyah', 'Syarkawi', 'Sukamta', 'Husaini', 'Yamin',
        'Iskandar', 'Fathurrahman', 'Syafruddin', 'Abidin', 'Noor', 'Gusti',
    ];

    private array $femaleFirstNames = [
        'Nor', 'Siti', 'Aisyah', 'Fatimah', 'Masniah', 'Rusmiati', 'Jumiati',
        'Norma', 'Rahimah', 'Salmah', 'Mardiah', 'Raudah', 'Rabiatul', 'Maimunah',
        'Husnul', 'Raudatul', 'Norhayati', 'Masliana', 'Norlaila', 'Rahmawati',
        'Rina', 'Sari', 'Dewi', 'Lina', 'Wati', 'Yanti', 'Tuti', 'Nani',
    ];

    private array $maleLastNames = [
        'bin Ahmad', 'bin Muhammad', 'bin Rahman', 'bin Arifin', 'bin Syahrani',
        'bin Noor', 'bin Fauzi', 'bin Yusuf', 'bin Husein', 'bin Hamdan',
        'bin Syarif', 'bin Hasan', 'bin Ruslan', 'bin Iskandar', '',
    ];

    private array $femaleLastNames = [
        'binti Ahmad', 'binti Muhammad', 'binti Rahman', 'binti Arifin',
        'binti Syahrani', 'binti Noor', 'binti Fauzi', 'binti Yusuf',
        'binti Husein', 'binti Hamdan', 'binti Syarif', 'binti Hasan', '',
    ];

    private array $availableAdmins = [];

    public function run(): void
    {
        $startTime = microtime(true);

        $this->command->info('🚀 Citizen Seeder - NIK 16 DIGIT FINAL');
        $this->command->info('📊 ' . number_format(self::TOTAL_CITIZENS) . ' citizens');

        Queue::fake([SendWhatsAppJob::class]);
        $this->loadAdminPool();

        // Optimize
        try {
            DB::statement('SET synchronous_commit = OFF');
            DB::statement('ALTER TABLE citizens DISABLE TRIGGER ALL');
            DB::statement('ALTER TABLE citizen_registration_logs DISABLE TRIGGER ALL');
        } catch (\Throwable) {}

        // Generate pools
        $this->command->info('🔢 Generating pools...');
        $nikPool = $this->generateNikPool(self::TOTAL_CITIZENS);
        $kkPool = $this->generateKKPool((int) ceil(self::TOTAL_CITIZENS / 3));
        $whatsappPool = $this->generateWhatsAppPool(self::TOTAL_CITIZENS);

        // Verify NIK
        $sampleNik = $nikPool[0];
        $this->command->info('  📌 Sample NIK: ' . $sampleNik . ' (' . strlen($sampleNik) . ' digits)');

        // Insert
        $selfRegisterCount = (int) (self::TOTAL_CITIZENS * 0.8);
        $adminWithPinCount = (int) (self::TOTAL_CITIZENS * 0.15);
        $totalChunks = (int) ceil(self::TOTAL_CITIZENS / self::CHUNK_SIZE);
        $bar = $this->command->getOutput()->createProgressBar(self::TOTAL_CITIZENS);
        $bar->start();

        $totalLogs = 0;
        $totalWithoutWA = 0;
        $counters = ['self' => 0, 'wa' => 0, 'print' => 0];
        $now = now()->toDateTimeString();

        for ($chunk = 0; $chunk < $totalChunks; $chunk++) {
            $citizenData = [];
            $registrationLogs = [];
            $start = $chunk * self::CHUNK_SIZE;
            $end = min($start + self::CHUNK_SIZE, self::TOTAL_CITIZENS);

            for ($i = $start; $i < $end; $i++) {
                if ($i < $selfRegisterCount) {
                    $mode = self::MODE_SELF_REGISTER;
                    $counters['self']++;
                } elseif ($i < $selfRegisterCount + $adminWithPinCount) {
                    $mode = self::MODE_ADMIN_WITH_PIN;
                    $counters['wa']++;
                } else {
                    $mode = self::MODE_ADMIN_WITHOUT_PIN;
                    $counters['print']++;
                }

                $nik = $nikPool[$i];
                $kkIndex = (int) floor($i / 3);
                $kk = $kkPool[$kkIndex % count($kkPool)];
                $whatsapp = $whatsappPool[$i];
                $citizenId = (string) Str::uuid();

                if ($mode === self::MODE_ADMIN_WITHOUT_PIN && $i % 3 === 0) {
                    $whatsapp = null;
                    $totalWithoutWA++;
                }

                $rawPin = (string) random_int(100000, 999999);
                $hashedPin = password_hash($rawPin, PASSWORD_BCRYPT, ['cost' => 8]);

                $daysAgo = random_int(1, 365);
                $createdAt = date('Y-m-d H:i:s', strtotime("-{$daysAgo} days"));
                
                $lastLogin = random_int(1, 100) <= 70 
                    ? date('Y-m-d H:i:s', strtotime("-" . random_int(0, 30) . " days"))
                    : null;

                $citizenData[] = [
                    'id'                       => $citizenId,
                    'nik'                      => $nik,
                    'family_card_number'       => $kk,
                    'full_name'                => $this->generateName(random_int(0, 1) ? 'male' : 'female'),
                    'whatsapp_number'          => $whatsapp,
                    'is_verified'              => true,
                    'pin'                      => $hashedPin,
                    'temporary_pin'            => null,
                    'temporary_pin_expired_at' => null,
                    'last_login_at'            => $lastLogin,
                    'created_at'               => $createdAt,
                    'updated_at'               => $now,
                ];

                if ($mode !== self::MODE_SELF_REGISTER) {
                    $admin = $this->availableAdmins[array_rand($this->availableAdmins)];
                    $registrationLogs[] = [
                        'id'         => (string) Str::uuid(),
                        'citizen_id' => $citizenId,
                        'admin_id'   => $admin['id'],
                        'admin_name' => $admin['name'],
                        'admin_role' => $admin['role'],
                        'action'     => $mode === self::MODE_ADMIN_WITH_PIN ? 'register_with_pin' : 'register_without_pin',
                        'metadata'   => json_encode(['nik' => $nik, 'whatsapp_number' => $whatsapp]),
                        'created_at' => $createdAt,
                        'updated_at' => $createdAt,
                    ];
                    $totalLogs++;
                }

                $bar->advance();
            }

            DB::table('citizens')->insert($citizenData);
            if ($registrationLogs) {
                DB::table('citizen_registration_logs')->insert($registrationLogs);
            }

            $this->command->info("  ↳ Chunk " . ($chunk + 1) . "/{$totalChunks} OK");

            unset($citizenData, $registrationLogs);
            gc_collect_cycles();
        }

        $bar->finish();
        $this->command->newLine(2);

        // Cleanup
        try {
            DB::statement('ALTER TABLE citizens ENABLE TRIGGER ALL');
            DB::statement('ALTER TABLE citizen_registration_logs ENABLE TRIGGER ALL');
            DB::statement('SET synchronous_commit = ON');
        } catch (\Throwable) {}

        // Summary
        $duration = round(microtime(true) - $startTime, 2);
        $this->command->info('✅ DONE in ' . $duration . 's');
        $this->command->info('👥 ' . number_format(self::TOTAL_CITIZENS) . ' citizens');
        $this->command->info('📱 WA: ' . number_format(self::TOTAL_CITIZENS - $totalWithoutWA));
        $this->command->info('📵 No WA: ' . number_format($totalWithoutWA));
        $this->command->info('📝 Logs: ' . number_format($totalLogs));
    }

    private function generateNikPool(int $count): array
    {
        $pool = [];
        $generated = [];

        for ($i = 0; $i < $count; $i++) {
            do {
                // Format: 63 + 2 + 2 + 2 + 2 + 2 + 2 + 2 = 16 DIGIT
                $kab = str_pad((string) random_int(1, 13), 2, '0', STR_PAD_LEFT);
                $kec = str_pad((string) random_int(1, 99), 2, '0', STR_PAD_LEFT);
                $desa = str_pad((string) random_int(1, 99), 2, '0', STR_PAD_LEFT);
                $tgl = str_pad((string) random_int(1, 28), 2, '0', STR_PAD_LEFT);
                $bln = str_pad((string) random_int(1, 12), 2, '0', STR_PAD_LEFT);
                $thn = str_pad((string) random_int(40, 99), 2, '0', STR_PAD_LEFT);
                $urut = str_pad((string) random_int(1, 99), 2, '0', STR_PAD_LEFT); // 2 DIGIT!

                $nik = '63' . $kab . $kec . $desa . $tgl . $bln . $thn . $urut;
                
            } while (isset($generated[$nik]));

            $generated[$nik] = true;
            $pool[] = $nik;
        }

        return $pool;
    }

    private function generateKKPool(int $count): array
    {
        $pool = [];
        $generated = [];

        for ($i = 0; $i < $count; $i++) {
            do {
                $kk = self::KALSEL_CODE
                    . str_pad((string) random_int(1, 13), 2, '0', STR_PAD_LEFT)
                    . str_pad((string) random_int(1, 99), 2, '0', STR_PAD_LEFT)
                    . str_pad((string) random_int(1, 99), 2, '0', STR_PAD_LEFT)
                    . str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            } while (isset($generated[$kk]));

            $generated[$kk] = true;
            $pool[] = $kk;
        }

        return $pool;
    }

    private function generateWhatsAppPool(int $count): array
    {
        $pool = [];
        $generated = [];

        for ($i = 0; $i < $count; $i++) {
            do {
                $wa = '08' . str_pad((string) random_int(10000000, 99999999), 10, '0', STR_PAD_LEFT);
            } while (isset($generated[$wa]));

            $generated[$wa] = true;
            $pool[] = $wa;
        }

        return $pool;
    }

    private function generateName(string $gender): string
    {
        $first = $gender === 'male' 
            ? $this->maleFirstNames[array_rand($this->maleFirstNames)]
            : $this->femaleFirstNames[array_rand($this->femaleFirstNames)];
        
        $last = $gender === 'male'
            ? $this->maleLastNames[array_rand($this->maleLastNames)]
            : $this->femaleLastNames[array_rand($this->femaleLastNames)];

        return trim($first . ' ' . $last);
    }

    private function loadAdminPool(): void
    {
        $admins = Admin::whereIn('role', ['regency_admin', 'district_admin', 'village_officer'])
            ->where('is_active', true)
            ->get(['id', 'name', 'role'])
            ->toArray();

        $this->availableAdmins = $admins ?: [[
            'id'   => (string) Str::uuid(),
            'name' => 'System',
            'role' => 'super_admin',
        ]];
    }
}