<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\District;
use App\Models\Regency;
use App\Models\Village;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\Uid\Uuid;

final class AdminSeeder extends Seeder
{
    /**
     * Development-only fallback. Production seeding requires
     * ADMIN_INITIAL_PASSWORD to be set explicitly (see initialPassword()).
     */
    public const DEFAULT_PASSWORD = 'SabanaKalsel63!';

    private const KALSEL_CODE = '63';

    private const SUPER_ADMIN_NIP = '199001012020011001';

    private const REGENCY_ADMINS_PER_REGENCY = 3;

    private const DISTRICT_ADMINS_PER_DISTRICT = 2;

    private const VILLAGE_OFFICERS_PER_VILLAGE = 2;

    private const MALE_FIRST_NAMES = [
        'Ahmad', 'Muhammad', 'Rahmat', 'Rusdi', 'Junaidi', 'Syarifuddin', 'Arbain',
        'Riduan', 'Zainal', 'Hamdani', 'Bahrudin', 'Khairul', 'Samsul', 'Rizky', 'Fauzan',
    ];

    private const FEMALE_FIRST_NAMES = [
        'Nor', 'Siti', 'Aisyah', 'Fatimah', 'Masniah', 'Rusmiati', 'Jumiati',
        'Norma', 'Rahimah', 'Salmah', 'Mardiah', 'Raudah', 'Rabiatul', 'Maimunah', 'Husnul',
    ];

    private const MALE_HONORIFICS = ['H.', 'Drs.', 'M.', 'A.'];

    private const FEMALE_HONORIFICS = ['Hj.', 'S.', 'N.'];

    private const ACADEMIC_SUFFIXES = ['S.Sos', 'SE', 'S.Pd', 'S.STP', 'S.Kom', 'M.AP', 'MM'];

    private const VILLAGE_MALE_NAMES = [
        'Budi', 'Anto', 'Rudi', 'Dodi', 'Hendra', 'Agus', 'Eko',
        'Wawan', 'Joko', 'Tono', 'Udin', 'Asep', 'Bambang', 'Dedi', 'Imam',
    ];

    private const VILLAGE_FEMALE_NAMES = [
        'Ani', 'Sari', 'Rina', 'Dewi', 'Lina', 'Wati', 'Yanti',
        'Tuti', 'Nani', 'Mega', 'Indah', 'Ratna', 'Putri', 'Lia', 'Dina',
    ];

    private const VILLAGE_MALE_HONORIFICS = ['Bpk.', 'Sdr.'];

    private const VILLAGE_FEMALE_HONORIFICS = ['Ibu', 'Sdri.'];

    /** @var array<string, string> */
    private array $regencyNames = [
        '6301' => 'Tanah Laut', '6302' => 'Kotabaru', '6303' => 'Banjar',
        '6304' => 'Barito Kuala', '6305' => 'Tapin', '6306' => 'Hulu Sungai Selatan',
        '6307' => 'Hulu Sungai Tengah', '6308' => 'Hulu Sungai Utara', '6309' => 'Tabalong',
        '6310' => 'Tanah Bumbu', '6311' => 'Balangan', '6371' => 'Banjarmasin', '6372' => 'Banjarbaru',
    ];

    /** @var array<string, array<int, string>> */
    private array $regencyAdminNames = [
        'Tanah Laut' => ['Drs. H. Sukamta, M.Si', 'Hj. Raudatul Jannah, S.Sos', 'M. Arifin, S.STP., M.AP'],
        'Kotabaru' => ['H. Syarkawi, SE', 'Rahmadi Noor, S.STP', 'Noor Asiah, S.Sos., MM'],
        'Banjar' => ['H. Gusti Iskandar, S.Sos', 'Drs. M. Yusuf, MM', 'Akhmad Rijani, SE'],
        'Barito Kuala' => ['H. Zainal Abidin, S.Pd', 'Noor Asiah, S.Sos', 'M. Noor Ifansyah, S.STP'],
        'Tapin' => ['Drs. H. M. Yusuf, MM', 'Hj. Masliana, S.Pd', 'Siti Rahmah, S.STP'],
        'Hulu Sungai Selatan' => ['H. Syahrani, S.Sos., M.AP', 'M. Noor Ifansyah, S.STP', 'Norhayati, SE'],
        'Hulu Sungai Tengah' => ['Drs. H. Fathurrahman', 'Hj. Masliana, S.Pd', 'Rahmawati, SE., MM'],
        'Hulu Sungai Utara' => ['H. Ahmad Husaini, S.Sos', 'Norhayati, SE', 'Rina Marlina, SE'],
        'Tabalong' => ['Drs. H. M. Yamin, MM', 'Siti Rahmah, S.STP', 'H. M. Rusli, S.Sos., M.AP'],
        'Tanah Bumbu' => ['H. M. Rusli, S.Sos., M.AP', 'Rina Marlina, SE', 'Norlaila, S.Sos'],
        'Balangan' => ['H. Syafruddin, S.Pd., MM', 'Norlaila, S.Sos', 'Drs. H. Sukamta, M.Si'],
        'Banjarmasin' => ['Drs. H. M. Noor, M.AP', 'Hj. Siti Aminah, S.Sos', 'M. Arifin, S.STP'],
        'Banjarbaru' => ['H. Gusti M. Yamin, S.STP', 'Rahmawati, SE., MM', 'H. Syarkawi, SE'],
    ];

    private string $passwordHash = '';

    private int $nipSequence = 0;

    public function run(): void
    {
        if (self::isComplete()) {
            $this->command?->info('⏭️  Data admin sudah lengkap, seeding dilewati.');

            return;
        }

        // Satu hash untuk semua akun demo: bcrypt cost 12 ±0,2 detik per panggilan,
        // jadi hashing per baris membuat seeder ini butuh belasan menit.
        $this->passwordHash = Hash::make(self::initialPassword());
        $this->nipSequence = 0;

        DB::transaction(function (): void {
            $this->seedSuperAdmin();
            $this->seedRegencyAdmins();
            $this->seedDistrictAdmins();
            $this->seedVillageOfficers();
        });

        $this->command?->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
        $this->command?->info('🎉 Total admin: '.DB::table('admins')->count());
        $this->command?->info('🔑 Password demo diambil dari ADMIN_INITIAL_PASSWORD (tidak ditampilkan).');
        $this->command?->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
    }

    /**
     * Resolve the seeded demo password.
     *
     * ADMIN_INITIAL_PASSWORD always wins. Outside production the historical
     * development password is kept as a fallback for local convenience;
     * in production seeding without an explicit password fails fast.
     */
    public static function initialPassword(): string
    {
        $password = env('ADMIN_INITIAL_PASSWORD');

        if (is_string($password) && $password !== '') {
            return $password;
        }

        if (app()->environment('production')) {
            throw new \RuntimeException(
                'ADMIN_INITIAL_PASSWORD wajib diisi untuk seeding admin di production.'
            );
        }

        return self::DEFAULT_PASSWORD;
    }

    /**
     * Cek cepat apakah seluruh admin wilayah Kalsel sudah ter-seed.
     * Dipakai agar `db:seed` pada setiap bootstrap tidak mengulang pekerjaan.
     */
    public static function isComplete(): bool
    {
        $regencyIds = Regency::query()
            ->where('province_id', self::KALSEL_CODE)
            ->pluck('id');

        if ($regencyIds->isEmpty()) {
            return false;
        }

        $districtIds = District::query()
            ->whereIn('regency_id', $regencyIds)
            ->pluck('id');

        $villageIds = Village::query()
            ->whereIn('district_id', $districtIds)
            ->pluck('id');

        if ($villageIds->isEmpty()) {
            return false;
        }

        return DB::table('admins')->where('role', 'super_admin')->whereNull('deleted_at')->exists()
            && DB::table('admins')
                ->where('role', 'regency_admin')
                ->whereIn('regency_id', $regencyIds)
                ->count() >= $regencyIds->count() * self::REGENCY_ADMINS_PER_REGENCY
            && DB::table('admins')
                ->where('role', 'district_admin')
                ->whereIn('district_id', $districtIds)
                ->count() >= $districtIds->count() * self::DISTRICT_ADMINS_PER_DISTRICT
            && DB::table('admins')
                ->where('role', 'village_officer')
                ->whereIn('village_id', $villageIds)
                ->count() >= $villageIds->count() * self::VILLAGE_OFFICERS_PER_VILLAGE;
    }

    private function seedSuperAdmin(): void
    {
        $this->upsertAdmins([[
            'id' => $this->uuidFor(self::SUPER_ADMIN_NIP),
            'nip' => self::SUPER_ADMIN_NIP,
            'name' => 'H. Ahmad Fauzi, S.Sos., M.AP',
            'password' => $this->passwordHash,
            'role' => 'super_admin',
            'is_active' => true,
            'created_at' => $this->createdAt('super-admin', 24),
            'updated_at' => now(),
            'deleted_at' => null,
        ]], [
            'name', 'password', 'role', 'is_active', 'deleted_at', 'updated_at',
        ]);

        $this->command?->info('✅ 1 Super Admin');
    }

    private function seedRegencyAdmins(): void
    {
        $regencies = Regency::query()
            ->where('province_id', self::KALSEL_CODE)
            ->orderBy('id')
            ->get();

        $rows = [];

        foreach ($regencies as $regency) {
            $shortName = $this->regencyNames[$regency->id] ?? $regency->name;
            $names = $this->regencyAdminNames[$shortName] ?? ['Admin 1', 'Admin 2', 'Admin 3'];

            for ($index = 0; $index < self::REGENCY_ADMINS_PER_REGENCY; $index++) {
                $seed = "regency:{$regency->id}:{$index}";
                $nip = $this->generateNip($seed);
                $status = $this->statusFor($seed);

                $rows[] = [
                    'id' => $this->uuidFor($nip),
                    'nip' => $nip,
                    'name' => $names[$index] ?? 'Admin '.($index + 1),
                    'password' => $this->passwordHash,
                    'role' => 'regency_admin',
                    'regency_id' => $regency->id,
                    'is_active' => $status === 'active',
                    'created_at' => $this->createdAt($seed, 24),
                    'updated_at' => now(),
                    'deleted_at' => $status === 'deleted' ? $this->deletedAt($seed, 180) : null,
                ];
            }
        }

        $this->upsertAdmins($rows, [
            'name', 'password', 'role', 'regency_id', 'is_active', 'deleted_at', 'updated_at',
        ]);

        $this->command?->info('✅ '.count($rows).' Regency Admins');
    }

    private function seedDistrictAdmins(): void
    {
        $districts = District::query()
            ->whereHas('regency', fn ($query) => $query->where('province_id', self::KALSEL_CODE))
            ->orderBy('id')
            ->get();

        $rows = [];

        foreach ($districts as $district) {
            for ($index = 0; $index < self::DISTRICT_ADMINS_PER_DISTRICT; $index++) {
                $seed = "district:{$district->id}:{$index}";
                $nip = $this->generateNip($seed);
                $status = $this->statusFor($seed);

                $rows[] = [
                    'id' => $this->uuidFor($nip),
                    'nip' => $nip,
                    'name' => $this->generateDistrictAdminName($seed),
                    'password' => $this->passwordHash,
                    'role' => 'district_admin',
                    'regency_id' => $district->regency_id,
                    'district_id' => $district->id,
                    'is_active' => $status === 'active',
                    'created_at' => $this->createdAt($seed, 18),
                    'updated_at' => now(),
                    'deleted_at' => $status === 'deleted' ? $this->deletedAt($seed, 270) : null,
                ];
            }
        }

        $this->upsertAdmins($rows, [
            'name', 'password', 'role', 'regency_id', 'district_id', 'is_active', 'deleted_at', 'updated_at',
        ]);

        $this->command?->info('✅ '.count($rows).' District Admins');
    }

    private function seedVillageOfficers(): void
    {
        $villages = Village::query()
            ->with('district')
            ->whereHas('district.regency', fn ($query) => $query->where('province_id', self::KALSEL_CODE))
            ->orderBy('id')
            ->get();

        $rows = [];

        foreach ($villages as $village) {
            for ($index = 0; $index < self::VILLAGE_OFFICERS_PER_VILLAGE; $index++) {
                $seed = "village:{$village->id}:{$index}";
                $nip = $this->generateNip($seed);
                $status = $this->statusFor($seed);

                $rows[] = [
                    'id' => $this->uuidFor($nip),
                    'nip' => $nip,
                    'name' => $this->generateVillageOfficerName($seed),
                    'password' => $this->passwordHash,
                    'role' => 'village_officer',
                    'regency_id' => $village->district?->regency_id,
                    'district_id' => $village->district_id,
                    'village_id' => $village->id,
                    'is_active' => $status === 'active',
                    'created_at' => $this->createdAt($seed, 18),
                    'updated_at' => now(),
                    'deleted_at' => $status === 'deleted' ? $this->deletedAt($seed, 365) : null,
                ];
            }
        }

        $this->upsertAdmins($rows, [
            'name', 'password', 'role', 'regency_id', 'district_id', 'village_id', 'is_active', 'deleted_at', 'updated_at',
        ]);

        $this->command?->info('✅ '.count($rows).' Village Officers');
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<int, string>  $updateColumns
     */
    private function upsertAdmins(array $rows, array $updateColumns): void
    {
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('admins')->upsert($chunk, ['nip'], $updateColumns);
        }
    }

    /**
     * NIP deterministik: urutan seed stabil karena semua query diurutkan by id,
     * sehingga `upsert` memperbarui baris yang sama alih-alih menambah baris baru.
     */
    private function generateNip(string $seed): string
    {
        $this->nipSequence++;
        $hash = crc32($seed);

        return sprintf(
            '%04d%02d01%010d',
            1980 + ($hash % 21),
            1 + (($hash >> 4) % 12),
            $this->nipSequence,
        );
    }

    private function uuidFor(string $nip): string
    {
        return Uuid::v5(Uuid::fromString(Uuid::NAMESPACE_URL), 'sabana:admin:'.$nip)->toRfc4122();
    }

    private function statusFor(string $seed): string
    {
        $value = $this->stableInt($seed, 'status', 100);

        return match (true) {
            $value < 85 => 'active',
            $value < 95 => 'inactive',
            default => 'deleted',
        };
    }

    private function createdAt(string $seed, int $maxMonths): Carbon
    {
        return now()
            ->subMonths($this->stableInt($seed, 'created', $maxMonths + 1))
            ->startOfMonth();
    }

    private function deletedAt(string $seed, int $maxDays): Carbon
    {
        return now()->subDays(30 + $this->stableInt($seed, 'deleted', $maxDays - 30));
    }

    private function stableInt(string $seed, string $salt, int $modulo): int
    {
        return crc32($seed.':'.$salt) % max(1, $modulo);
    }

    /**
     * @param  array<int, string>  $values
     */
    private function pick(array $values, string $seed, string $salt): string
    {
        return $values[$this->stableInt($seed, $salt, count($values))];
    }

    private function generateDistrictAdminName(string $seed): string
    {
        $isMale = $this->stableInt($seed, 'gender', 2) === 0;

        $firstName = $this->pick(
            $isMale ? self::MALE_FIRST_NAMES : self::FEMALE_FIRST_NAMES,
            $seed,
            'first-name',
        );

        $honorific = $this->pick(
            $isMale ? self::MALE_HONORIFICS : self::FEMALE_HONORIFICS,
            $seed,
            'honorific',
        );

        $suffix = $this->pick(self::ACADEMIC_SUFFIXES, $seed, 'suffix');

        return "{$honorific} {$firstName}, {$suffix}";
    }

    private function generateVillageOfficerName(string $seed): string
    {
        $isMale = $this->stableInt($seed, 'gender', 2) === 0;

        $name = $this->pick(
            $isMale ? self::VILLAGE_MALE_NAMES : self::VILLAGE_FEMALE_NAMES,
            $seed,
            'name',
        );

        $honorific = $this->pick(
            $isMale ? self::VILLAGE_MALE_HONORIFICS : self::VILLAGE_FEMALE_HONORIFICS,
            $seed,
            'honorific',
        );

        return "{$honorific} {$name}";
    }
}
