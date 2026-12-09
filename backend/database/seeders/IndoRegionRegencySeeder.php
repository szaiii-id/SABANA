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

class IndoRegionRegencySeeder extends Seeder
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
        $regencies = RawDataGetter::getRegencies();

        $this->upsertRegionRows('regencies', $regencies);
    }
}
