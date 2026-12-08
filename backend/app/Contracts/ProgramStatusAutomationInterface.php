<?php

declare(strict_types=1);

namespace App\Contracts;

interface ProgramStatusAutomationInterface
{
    public function autoToggleStatuses(): array;

    public function notifyQuotaThreshold(): array;
}
