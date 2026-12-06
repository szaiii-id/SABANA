<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Services\Admin\SpkService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

final class CalculateSpkJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 600;
    public int $tries = 1;

    public function __construct(
        private readonly string $programId,
        private readonly array $filters = []
    ) {}

    public function handle(SpkService $spkService): void
    {
        $cacheKey = 'spk_result:' . $this->programId . ':' . md5(serialize($this->filters));
        
        try {
            Log::info('SPK Job started', ['program_id' => $this->programId]);
            
            $data = $spkService->getSpkData($this->programId, $this->filters);
            
            Cache::tags(['spk'])->put($cacheKey, $data, now()->addMinutes(30));
            
            Log::info('SPK Job completed', [
                'program_id' => $this->programId,
                'total'      => $data['total_alternatives'] ?? 0
            ]);
        } catch (\Exception $e) {
            Log::error('SPK Job failed', [
                'program_id' => $this->programId,
                'error'      => $e->getMessage()
            ]);
            throw $e;
        }
    }
}