<?php

namespace Tests\Unit\Services;

use App\Contracts\SearchEngineInterface;
use App\Models\Citizen;
use App\Repositories\Contracts\CitizenRepositoryInterface;
use App\Services\CitizenService;
use App\Services\FonnteService;
use Illuminate\Support\Facades\Hash;
use Mockery;
use Tests\TestCase;

class CitizenRegistrationTest extends TestCase
{
    protected $citizenRepo;

    protected $elastic;

    protected $fonnte;

    protected $citizenService;

    protected $validData;

    protected function setUp(): void
    {
        parent::setUp();

        $this->citizenRepo = Mockery::mock(CitizenRepositoryInterface::class);
        $this->fonnte = Mockery::mock(FonnteService::class);
        $this->elastic = Mockery::mock(SearchEngineInterface::class);

        $this->citizenService = new CitizenService(
            $this->citizenRepo,
            $this->elastic,
            $this->fonnte
        );

        // KITA BUAT DATA STANDAR AGAR TIDAK ERROR "Undefined array key"
        $this->validData = [
            'nik' => '6301012345678901',
            'family_card_number' => '6301012345678902',
            'full_name' => 'Akhmad Jainudin',
            'whatsapp_number' => '08123456789',
            'pin' => '123456',
        ];
    }

    protected function tearDown(): void
    {
        Mockery::close(); // Tutup Mockery dulu
        parent::tearDown(); // Baru panggil tearDown bawaan Laravel
    }

    /**
     * [SUCCESS] Registrasi warga baru
     */
    public function test_register_citizen_successfully(): void
    {
        $citizen = new Citizen($this->validData);
        $citizen->id = '019eba77-0000-7000-0000-0000000000c1';
        $citizen->created_at = now();

        $this->citizenRepo->shouldReceive('findByNikWithLock')->with($this->validData['nik'])->andReturn(null);
        $this->citizenRepo->shouldReceive('isOtpExpired')->andReturn(false);
        $this->citizenRepo->shouldReceive('create')->once()->andReturn($citizen);

        $result = $this->citizenService->registerCitizen($this->validData);

        $this->assertEquals($this->validData['nik'], $result->nik);
    }

    /**
     * [EDGE CASE] Update data warga yang belum verifikasi
     */
    public function test_register_updates_existing_unverified_citizen(): void
    {
        // FIX 2: Lengkapi data existing agar Fonnte tidak menerima nomor WA null
        $existingCitizen = new Citizen([
            'nik' => '6301012345678901',
            'family_card_number' => '6301012345678902',
            'full_name' => 'Akhmad Jainudin',
            'whatsapp_number' => '08123456789', // Ini yang tadi kurang
            'is_verified' => false,
        ]);
        $existingCitizen->id = '019eba77-0000-7000-0000-0000000000c2';
        $existingCitizen->created_at = now();

        $this->citizenRepo->shouldReceive('isOtpExpired')->andReturn(true);
        $this->citizenRepo->shouldReceive('findByNikWithLock')->with($this->validData['nik'])->andReturn($existingCitizen);
        $this->citizenRepo->shouldReceive('update')->once()->andReturn(true);
        $this->citizenRepo->shouldReceive('findByNikWithLock')->andReturn($existingCitizen);

        $result = $this->citizenService->registerCitizen($this->validData);

        $this->assertEquals($this->validData['nik'], $result->nik);
    }

    /**
     * [NEGATIVE] Gagal registrasi karena sudah aktif
     */
    public function test_register_throws_exception_if_citizen_already_verified(): void
    {
        $verifiedCitizen = new Citizen(['nik' => '6301012345678901', 'is_verified' => true]);

        $this->citizenRepo->shouldReceive('findByNikWithLock')->andReturn($verifiedCitizen);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('NIK ini sudah terdaftar. Gunakan fitur Lupa PIN jika Anda pemilik akun.');

        // FIX 3: Gunakan $this->validData agar "pin" terbaca oleh Hash::make
        $this->citizenService->registerCitizen($this->validData);
    }

    /**
     * [EDGE CASE] Database Rollback saat error
     */
    public function test_register_rolls_back_on_database_error(): void
    {
        $this->citizenRepo->shouldReceive('findByNikWithLock')->andThrow(new \Exception('Database Connection Failed'));

        $this->expectException(\Exception::class);

        // FIX 4: Gunakan $this->validData
        $this->citizenService->registerCitizen($this->validData);
    }
}
