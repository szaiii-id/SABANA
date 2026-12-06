<?php

namespace Database\Seeders;

use App\Services\Admin\ProgramSearchService;
use App\Services\Admin\SubmissionSearchService;
use App\Services\Admin\CitizenSearchService;
use Elastic\Elasticsearch\Client;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Database\Seeders\IndoRegionSeeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // FASE 1: WILAYAH
        if (!DB::table('provinces')->exists()) {
            $this->call([IndoRegionSeeder::class]);
            $this->command->info('✅ Data wilayah berhasil di-seed.');
        } else {
            $this->command->info('⏭️  Data wilayah sudah ada, dilewati.');
        }

        // FASE 2: ADMIN
        if (!DB::table('admins')->where('role', 'super_admin')->exists()) {
            $this->call([AdminSeeder::class]);
            $this->command->info('✅ Admin seeding selesai.');
        } else {
            $this->command->info('⏭️  Admin sudah ada, dilewati.');
        }
        
        // SELESAI, tidak ada FASE 3
        $this->command->info('✅ Semua seeding selesai.');
    }

    // private function resyncElasticsearch(): void
    // {
    //     $es = app(Client::class);
    //
    //     // Hapus index lama
    //     $indices = ['sabana_submissions', 'sabana_programs', 'citizens'];
    //     foreach ($indices as $index) {
    //         try {
    //             $es->indices()->delete(['index' => $index]);
    //         } catch (\Exception) {
    //             // Index belum ada
    //         }
    //     }
    //
    //     // Buat index baru
    //     app(CitizenSearchService::class)->ensureIndexExists();
    //     app(ProgramSearchService::class)->createIndex();
    //     app(SubmissionSearchService::class)->ensureIndexExists();
    //
    //     // Reindex data
    //     app(SubmissionSearchService::class)->reindexAll();
    //
    //     $this->command->info('✅ Elasticsearch resynced.');
    // }
}