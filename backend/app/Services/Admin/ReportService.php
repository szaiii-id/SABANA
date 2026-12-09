<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\Admin;
use App\Repositories\Contracts\ReportRepositoryInterface;

final readonly class ReportService
{
    public function __construct(
        private ReportRepositoryInterface $reportRepository
    ) {}

    public function budgetSummary(array $filters, Admin $admin): array
    {
        return $this->reportRepository->budgetSummary($filters, $admin);
    }

    public function programRecipients(array $filters, Admin $admin): array
    {
        return $this->reportRepository->programRecipients($filters, $admin);
    }

    public function mostAppliedPrograms(array $filters, Admin $admin): array
    {
        return $this->reportRepository->mostAppliedPrograms($filters, $admin);
    }

    public function citizenRegisteredByAdmin(array $filters, Admin $admin): array
    {
        return $this->reportRepository->citizenRegisteredByAdmin($filters, $admin);
    }

    public function readyForDisbursement(array $filters, Admin $admin): array
    {
        return $this->reportRepository->readyForDisbursement($filters, $admin);
    }

    public function pendingEvaluation(array $filters, Admin $admin): array
    {
        return $this->reportRepository->pendingEvaluation($filters, $admin);
    }

    public function revokedRecipients(array $filters, Admin $admin): array
    {
        return $this->reportRepository->revokedRecipients($filters, $admin);
    }

    public function approvedRecipients(array $filters, Admin $admin): array
    {
        return $this->reportRepository->approvedRecipients($filters, $admin);
    }

    public function disbursedRecipients(array $filters, Admin $admin): array
    {
        return $this->reportRepository->disbursedRecipients($filters, $admin);
    }
}
