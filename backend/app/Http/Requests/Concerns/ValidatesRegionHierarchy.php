<?php

declare(strict_types=1);

namespace App\Http\Requests\Concerns;

use App\Models\District;
use App\Models\Village;
use Illuminate\Contracts\Validation\Validator;

trait ValidatesRegionHierarchy
{
    protected function validateRegionHierarchy(
        Validator $validator,
        ?string $regencyId,
        ?string $districtId,
        ?string $villageId,
    ): void {
        $validator->after(function (Validator $validator) use ($regencyId, $districtId, $villageId): void {
            if (! $regencyId || ! $districtId || ! $villageId) {
                return;
            }

            $district = District::query()->find($districtId);

            if (! $district || $district->regency_id !== $regencyId) {
                $validator->errors()->add(
                    'district_id',
                    'Kecamatan tidak sesuai dengan kabupaten/kota yang dipilih.'
                );

                return;
            }

            $village = Village::query()->find($villageId);

            if (! $village || $village->district_id !== $districtId) {
                $validator->errors()->add(
                    'village_id',
                    'Desa/kelurahan tidak sesuai dengan kecamatan yang dipilih.'
                );
            }
        });
    }
}
