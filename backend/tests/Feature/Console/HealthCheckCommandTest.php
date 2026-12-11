<?php

declare(strict_types=1);

namespace Tests\Feature\Console;

use App\Models\OutboxEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class HealthCheckCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_check_passes_with_skip_external_on_clean_state(): void
    {
        $exit = Artisan::call('sabana:health-check', ['--skip-external' => true]);
        $output = Artisan::output();

        $this->assertSame(0, $exit);
        $this->assertStringContainsString('[OK] database', $output);
        $this->assertStringContainsString('[OK] outbox', $output);
    }

    public function test_health_check_fails_in_production_without_sentry_dsn(): void
    {
        config([
            'app.env' => 'production',
            'sentry.dsn' => null,
        ]);

        $exit = Artisan::call('sabana:health-check', ['--skip-external' => true]);
        $output = Artisan::output();

        $this->assertSame(1, $exit);
        $this->assertStringContainsString('[FAIL] sentry', $output);
    }

    public function test_health_check_passes_sentry_check_in_production_with_dsn(): void
    {
        config([
            'app.env' => 'production',
            'sentry.dsn' => 'https://examplePublicKey@o0.ingest.sentry.io/0',
        ]);

        $exit = Artisan::call('sabana:health-check', ['--skip-external' => true]);
        $output = Artisan::output();

        $this->assertSame(0, $exit);
        $this->assertStringContainsString('[OK] sentry', $output);
    }

    public function test_health_check_skips_sentry_failure_outside_production(): void
    {
        config([
            'app.env' => 'testing',
            'sentry.dsn' => null,
        ]);

        $exit = Artisan::call('sabana:health-check', ['--skip-external' => true]);

        $this->assertSame(0, $exit);
        $this->assertStringContainsString('[OK] sentry', Artisan::output());
    }

    public function test_health_check_fails_with_stale_pending_outbox_event(): void
    {
        $event = OutboxEvent::record(OutboxEvent::TYPE_WHATSAPP_SEND, [
            'target' => '6281234567890',
            'message' => 'halo',
        ]);
        $event->forceFill(['created_at' => now()->subHour()])->save();

        $exit = Artisan::call('sabana:health-check', ['--skip-external' => true]);

        $this->assertSame(1, $exit);
        $this->assertStringContainsString('[FAIL] outbox', Artisan::output());
    }

    public function test_health_check_fails_with_recent_failed_jobs(): void
    {
        DB::table('failed_jobs')->insert([
            'uuid' => (string) Str::uuid(),
            'connection' => 'redis',
            'queue' => 'default',
            'payload' => '{}',
            'exception' => 'boom',
            'failed_at' => now(),
        ]);

        $exit = Artisan::call('sabana:health-check', ['--skip-external' => true]);

        $this->assertSame(1, $exit);
        $this->assertStringContainsString('[FAIL] failed_jobs', Artisan::output());
    }
}
