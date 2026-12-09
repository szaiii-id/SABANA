<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\AdminRegionScope;
use App\Services\Admin\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboardService,
        private readonly AdminRegionScope $regionScope,
    ) {}

    public function regencyStats(Request $request, string $regencyId): JsonResponse
    {
        $this->regionScope->assertCanAccessRegion($request->user(), 'regency', $regencyId);

        return response()->json([
            'status' => 'success',
            'data' => $this->dashboardService->getRegencyStats($regencyId),
        ]);
    }

    public function districtDistribution(Request $request, string $regencyId): JsonResponse
    {
        $this->regionScope->assertCanAccessRegion($request->user(), 'regency', $regencyId);

        return response()->json([
            'status' => 'success',
            'data' => $this->dashboardService->getDistrictDistribution(
                $regencyId,
                $request->only(['tgl_mulai', 'tgl_akhir'])
            ),
        ]);
    }

    public function monthlyTrend(Request $request, string $regencyId): JsonResponse
    {
        $this->regionScope->assertCanAccessRegion($request->user(), 'regency', $regencyId);

        return response()->json([
            'status' => 'success',
            'data' => $this->dashboardService->getMonthlyTrend(
                $regencyId,
                $request->only(['tgl_mulai', 'tgl_akhir'])
            ),
        ]);
    }

    public function verificationStatus(Request $request, string $regencyId): JsonResponse
    {
        $this->regionScope->assertCanAccessRegion($request->user(), 'regency', $regencyId);

        return response()->json([
            'status' => 'success',
            'data' => $this->dashboardService->getVerificationStatus($regencyId),
        ]);
    }

    public function topVillages(Request $request, string $regencyId): JsonResponse
    {
        $this->regionScope->assertCanAccessRegion($request->user(), 'regency', $regencyId);

        return response()->json([
            'status' => 'success',
            'data' => $this->dashboardService->getTopVillages(
                $regencyId,
                $request->only(['tgl_mulai', 'tgl_akhir'])
            ),
        ]);
    }

    public function districtStats(Request $request, string $districtId): JsonResponse
    {
        $this->regionScope->assertCanAccessRegion($request->user(), 'district', $districtId);

        return response()->json([
            'status' => 'success',
            'data' => $this->dashboardService->getDistrictStats($districtId),
        ]);
    }

    public function villageDistribution(Request $request, string $districtId): JsonResponse
    {
        $this->regionScope->assertCanAccessRegion($request->user(), 'district', $districtId);

        return response()->json([
            'status' => 'success',
            'data' => $this->dashboardService->getVillageDistribution(
                $districtId,
                $request->only(['tgl_mulai', 'tgl_akhir'])
            ),
        ]);
    }

    public function districtMonthlyTrend(Request $request, string $districtId): JsonResponse
    {
        $this->regionScope->assertCanAccessRegion($request->user(), 'district', $districtId);

        return response()->json([
            'status' => 'success',
            'data' => $this->dashboardService->getDistrictMonthlyTrend(
                $districtId,
                $request->only(['tgl_mulai', 'tgl_akhir'])
            ),
        ]);
    }

    public function districtVerificationStatus(Request $request, string $districtId): JsonResponse
    {
        $this->regionScope->assertCanAccessRegion($request->user(), 'district', $districtId);

        return response()->json([
            'status' => 'success',
            'data' => $this->dashboardService->getDistrictVerificationStatus($districtId),
        ]);
    }

    public function villageStats(Request $request, string $villageId): JsonResponse
    {
        $this->regionScope->assertCanAccessRegion($request->user(), 'village', $villageId);

        return response()->json([
            'status' => 'success',
            'data' => $this->dashboardService->getVillageStats($villageId),
        ]);
    }

    public function recentCitizens(Request $request, string $villageId): JsonResponse
    {
        $this->regionScope->assertCanAccessRegion($request->user(), 'village', $villageId);

        return response()->json([
            'status' => 'success',
            'data' => $this->dashboardService->getRecentCitizens($villageId),
        ]);
    }
}
