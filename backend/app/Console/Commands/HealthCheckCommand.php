<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\OutboxEvent;
use Elastic\Elasticsearch\Client;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use Throwable;

final class HealthCheckCommand extends Command
{
    protected $signature = 'sabana:health-check {--skip-external : Skip Redis/Elasticsearch checks}';

    protected $description = 'Check database, cache, search, outbox and failed-job health; exit 1 when a critical check fails';

    /**
     * Pending outbox events older than this are considered stuck.
     */
    private const STALE_OUTBOX_MINUTES = 15;

    public function handle(Client $elasticsearch): int
    {
        $checks = [
            'database' => $this->checkDatabase(...),
            'outbox' => $this->checkOutbox(...),
            'failed_jobs' => $this->checkFailedJobs(...),
            'sentry' => $this->checkSentry(...),
        ];

        if (! $this->option('skip-external')) {
            $checks['redis'] = $this->checkRedis(...);
            $checks['elasticsearch'] = fn (): ?string => $this->checkElasticsearch($elasticsearch);
        }

        $healthy = true;

        foreach ($checks as $name => $check) {
            try {
                $detail = $check();
                $this->line("[OK] {$name}".($detail ? " — {$detail}" : ''));
            } catch (Throwable $e) {
                $healthy = false;
                $this->error("[FAIL] {$name} — {$e->getMessage()}");
                Log::error('Health check failed', ['check' => $name, 'error' => $e->getMessage()]);
            }
        }

        return $healthy ? self::SUCCESS : self::FAILURE;
    }

    /**
     * Production must have error reporting wired up: a missing Sentry DSN
     * means production errors are only visible in server logs (A09). The
     * check is informational outside production so local/CI stay green.
     */
    private function checkSentry(): ?string
    {
        if (config('app.env') !== 'production') {
            return 'not required outside production';
        }

        if (! config('sentry.dsn')) {
            throw new \RuntimeException('SENTRY_LARABACK_DSN is not set; production errors will not be reported');
        }

        return 'configured';
    }

    private function checkDatabase(): ?string
    {
        DB::connection()->selectOne('SELECT 1');

        return 'connected';
    }

    private function checkRedis(): ?string
    {
        Redis::connection()->ping();

        return 'responsive';
    }

    private function checkElasticsearch(Client $client): ?string
    {
        $client->info();

        return 'responsive';
    }

    private function checkOutbox(): ?string
    {
        $stale = OutboxEvent::query()
            ->where('status', OutboxEvent::STATUS_PENDING)
            ->where('created_at', '<', now()->subMinutes(self::STALE_OUTBOX_MINUTES))
            ->count();

        if ($stale > 0) {
            throw new \RuntimeException("{$stale} outbox event(s) pending for more than ".self::STALE_OUTBOX_MINUTES.' minutes');
        }

        $failed = OutboxEvent::query()->where('status', OutboxEvent::STATUS_FAILED)->count();

        return "{$failed} permanently failed event(s)";
    }

    private function checkFailedJobs(): ?string
    {
        if (! DB::getSchemaBuilder()->hasTable('failed_jobs')) {
            return 'no failed_jobs table';
        }

        $recent = DB::table('failed_jobs')
            ->where('failed_at', '>=', now()->subHour())
            ->count();

        if ($recent > 0) {
            throw new \RuntimeException("{$recent} job(s) failed in the last hour");
        }

        return 'none in the last hour';
    }
}
