<?php

namespace Database\Seeders;

use App\Services\Admin\CitizenSearchService;
use App\Services\Admin\ProgramSearchService;
use App\Services\Admin\SubmissionSearchService;
use Elastic\Elasticsearch\Client;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // FASE 1: WILAYAH — semua tabel harus terisi, bukan hanya provinces.
        // Seed partial (mis. provinces ada tapi regencies kosong) harus diperbaiki.
        $regionTables = ['provinces', 'regencies', 'districts', 'villages'];
        $regionsComplete = true;

        foreach ($regionTables as $table) {
            if (! DB::table($table)->exists()) {
                $regionsComplete = false;
                break;
            }
        }

        if (! $regionsComplete) {
            $this->call([IndoRegionSeeder::class]);
            $this->command->info('✅ Data wilayah berhasil di-seed.');
        } else {
            $this->command->info('⏭️  Data wilayah sudah ada, dilewati.');
        }

        // FASE 2: ADMIN — hanya dijalankan jika jumlah admin belum lengkap.
        if (AdminSeeder::isComplete()) {
            $this->command->info('⏭️  Data admin sudah lengkap, dilewati.');
        } else {
            $this->call([AdminSeeder::class]);
            $this->command->info('✅ Admin seeding selesai.');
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
