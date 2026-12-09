<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Admin;

interface ReportRepositoryInterface
{
    public function budgetSummary(array $filters, Admin $admin): array;

    public function programRecipients(array $filters, Admin $admin): array;

    public function mostAppliedPrograms(array $filters, Admin $admin): array;

    public function citizenRegisteredByAdmin(array $filters, Admin $admin): array;

    public function readyForDisbursement(array $filters, Admin $admin): array;

    public function pendingEvaluation(array $filters, Admin $admin): array;

    public function revokedRecipients(array $filters, Admin $admin): array;

    public function approvedRecipients(array $filters, Admin $admin): array;

    public function disbursedRecipients(array $filters, Admin $admin): array;
}
