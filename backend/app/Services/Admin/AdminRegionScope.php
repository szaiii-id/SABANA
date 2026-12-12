<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Exceptions\DomainException;
use App\Models\Admin;
use App\Models\AssistanceSubmission;
use App\Models\District;
use App\Models\Village;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Single source of truth for regional authorization.
 *
 * Every admin action that touches a submission or a region must go through
 * this class so a regency admin can never reach another regency, a district
 * admin another district, and a village officer another village.
 */
final class AdminRegionScope
{
    public function apply(
        Builder $query,
        Admin $admin,
        string $regencyColumn = 'regency_id',
        string $districtColumn = 'district_id',
        string $villageColumn = 'village_id',
    ): Builder {
        if ($admin->isSuperAdmin()) {
            return $query;
        }

        if ($admin->isRegencyAdmin()) {
            return $admin->regency_id
                ? $query->where($regencyColumn, $admin->regency_id)
                : $query->whereRaw('1 = 0');
        }

        if ($admin->isDistrictAdmin()) {
            return $admin->district_id
                ? $query->where($districtColumn, $admin->district_id)
                : $query->whereRaw('1 = 0');
        }

        if ($admin->isVillageOfficer()) {
            return $admin->village_id
                ? $query->where($villageColumn, $admin->village_id)
                : $query->whereRaw('1 = 0');
        }

        return $query->whereRaw('1 = 0');
    }

    public function permits(Admin $admin, AssistanceSubmission $submission): bool
    {
        if ($admin->isSuperAdmin()) {
            return true;
        }

        if ($admin->isRegencyAdmin()) {
            return $admin->regency_id !== null
                && $submission->regency_id === $admin->regency_id;
        }

        if ($admin->isDistrictAdmin()) {
            return $admin->district_id !== null
                && $submission->district_id === $admin->district_id;
        }

        if ($admin->isVillageOfficer()) {
            return $admin->village_id !== null
                && $submission->village_id === $admin->village_id;
        }

        return false;
    }

    public function assertPermits(Admin $admin, ?AssistanceSubmission $submission): void
    {
        if (! $submission) {
            throw new DomainException('Pengajuan tidak ditemukan.');
        }

        if (! $this->permits($admin, $submission)) {
            throw new AccessDeniedHttpException(
                'Anda tidak memiliki akses ke data di luar wilayah kerja Anda.'
            );
        }
    }

    public function assertCanAccessRegion(Admin $admin, string $level, string $id): void
    {
        if ($admin->isSuperAdmin()) {
            return;
        }

        $allowed = match ($level) {
            'regency' => $admin->isRegencyAdmin() && $admin->regency_id === $id,
            'district' => $this->canAccessDistrict($admin, $id),
            'village' => $this->canAccessVillage($admin, $id),
            default => false,
        };

        if (! $allowed) {
            throw new AccessDeniedHttpException(
                'Anda tidak memiliki akses ke data di luar wilayah kerja Anda.'
            );
        }
    }

    private function canAccessDistrict(Admin $admin, string $districtId): bool
    {
        if ($admin->isDistrictAdmin()) {
            return $admin->district_id === $districtId;
        }

        if ($admin->isRegencyAdmin() && $admin->regency_id !== null) {
            return District::query()
                ->whereKey($districtId)
                ->where('regency_id', $admin->regency_id)
                ->exists();
        }

        return false;
    }

    private function canAccessVillage(Admin $admin, string $villageId): bool
    {
        if ($admin->isVillageOfficer()) {
            return $admin->village_id === $villageId;
        }

        if ($admin->isDistrictAdmin() && $admin->district_id !== null) {
            return Village::query()
                ->whereKey($villageId)
                ->where('district_id', $admin->district_id)
                ->exists();
        }

        if ($admin->isRegencyAdmin() && $admin->regency_id !== null) {
            return Village::query()
                ->whereKey($villageId)
                ->whereHas('district', fn (Builder $query) => $query->where('regency_id', $admin->regency_id))
                ->exists();
        }

        return false;
    }
}
