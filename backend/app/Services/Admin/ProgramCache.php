<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\AssistanceProgram;
use Illuminate\Support\Facades\Cache;

final class ProgramCache
{
    public function flush(): void
    {
        Cache::tags(['programs'])->flush();
        Cache::tags(['spk'])->flush();
        Cache::forget('citizen_active_programs');
    }

    public function activeIds(): array
    {
        return Cache::tags(['programs'])->remember(
            'active_program_ids',
            now()->addMinutes(30),
            fn (): array => AssistanceProgram::active()
                ->where('start_date', '<=', now())
                ->where(function ($q) {
                    $q->whereNull('end_date')
                        ->orWhere('end_date', '>=', now());
                })
                ->pluck('id')
                ->toArray()
        );
    }
}
