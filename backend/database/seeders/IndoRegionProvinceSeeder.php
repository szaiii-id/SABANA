<?php

/*
 * This file is part of the IndoRegion package.
 *
 * (c) Azis Hapidin <azishapidin.com | azishapidin@gmail.com>
 *
 */

namespace Database\Seeders;

use AzisHapidin\IndoRegion\RawDataGetter;
use Database\Seeders\Concerns\UpsertsRegionRows;
use Illuminate\Database\Seeder;

class IndoRegionProvinceSeeder extends Seeder
{
    use UpsertsRegionRows;

    /**
     * Run the database seeds.
     *
     * @deprecated
     *
     * @return void
     */
    public function run()
    {
        // Get Data
        $provinces = RawDataGetter::getProvinces();

        $this->upsertRegionRows('provinces', $provinces);
    }
}
