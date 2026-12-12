<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Back-office roles. Values match the `admins.role` enum column.
 */
enum AdminRole: string
{
    case SuperAdmin = 'super_admin';
    case RegencyAdmin = 'regency_admin';
    case DistrictAdmin = 'district_admin';
    case VillageOfficer = 'village_officer';
}
