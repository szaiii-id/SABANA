<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Jobs\SendWhatsAppJob;
use App\Models\Citizen;
use App\Repositories\Contracts\CitizenRepositoryInterface;
use App\Services\OtpManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Hash;
use Mockery;
use Tests\Concerns\DrainsOutbox;
use Tests\TestCase;

final class OtpManagerTest extends TestCase
{
    use DrainsOutbox;
    use RefreshDatabase;

    private CitizenRepositoryInterface $repository;

    private OtpManager $manager;

    protected function setUp(): void
    {
        parent::setUp();
        Bus::fake();
        $this->repository = Mockery::mock(CitizenRepositoryInterface::class);
        $this->manager = new OtpManager($this->repository);
    }

    public function test_generate_returns_six_digit_otp_in_range(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $otp = $this->manager->generate();

            $this->assertMatchesRegularExpression('/^\d{6}$/', $otp);
            $this->assertGreaterThanOrEqual(100000, (int) $otp);
            $this->assertLessThanOrEqual(999999, (int) $otp);
        }
    }

    public function test_send_registration_otp_stores_hash_and_dispatches_exact_message(): void
    {
        $citizen = $this->makeCitizen();
        $stored = [];

        $this->repository
            ->shouldReceive('update')
            ->with('citizen-1', Mockery::on(function (array $data) use (&$stored): bool {
                $stored = $data;

                return isset($data['temporary_pin'], $data['temporary_pin_expired_at']);
            }))
            ->once()
            ->andReturn(true);

        $this->manager->sendRegistrationOtp($citizen);

        $this->drainOutbox();

        $job = Bus::dispatched(SendWhatsAppJob::class)->first();
        preg_match('/\*(\d{6})\*/', $job->message, $matches);
        $otp = $matches[1] ?? null;

        $this->assertNotNull($otp);
        $this->assertTrue(Hash::check($otp, $stored['temporary_pin']));
        $this->assertEqualsWithDelta(10, abs($stored['temporary_pin_expired_at']->diffInMinutes(now())), 0.1);

        Bus::assertDispatched(SendWhatsAppJob::class, function (SendWhatsAppJob $job) use ($otp): bool {
            return $job->target === '081234567890'
                && $job->message === "*[SABANA KALSEL - KIRIM ULANG]*\n\n"
                    ."Halo Test Citizen,\n\n"
                    ."Kode verifikasi baru Anda adalah:\n\n"
                    ."*{$otp}*\n\n"
                    ."Berlaku 10 menit.\n"
                    .'Jangan berikan kode ini kepada siapa pun.';
        });
    }

    public function test_send_reset_pin_otp_dispatches_exact_message(): void
    {
        $this->manager->sendResetPinOtp($this->makeCitizen(), '123456');

        $this->drainOutbox();

        Bus::assertDispatched(SendWhatsAppJob::class, function (SendWhatsAppJob $job): bool {
            return $job->target === '081234567890'
                && $job->message === "Hallo Test Citizen,\n\n"
                    ."PIN sementara Anda untuk reset PIN di aplikasi SABANA:\n\n"
                    ."*123456*\n\n"
                    ."PIN ini berlaku selama 10 menit.\n"
                    .'Jangan bagikan PIN ini kepada siapa pun.';
        });
    }

    private function makeCitizen(): Citizen
    {
        $citizen = new Citizen;
        $citizen->id = 'citizen-1';
        $citizen->full_name = 'Test Citizen';
        $citizen->whatsapp_number = '081234567890';

        return $citizen;
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
