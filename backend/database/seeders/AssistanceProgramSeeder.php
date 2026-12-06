<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AssistanceProgram;
use Illuminate\Database\Seeder;

class AssistanceProgramSeeder extends Seeder
{
    public function run(): void
    {
        $programs = [
            // ==========================================
            // PROGRAM AKTIF 2026
            // ==========================================
            [
                'name' => 'BLT Dana Desa 2026',
                'slug' => 'blt-dana-desa-2026',
                'description' => 'Bantuan Langsung Tunai Dana Desa tahun 2026 untuk warga miskin terdampak krisis ekonomi.',
                'criteria' => [
                    'targets' => ['miskin_ekstrem', 'miskin'],
                    'documents' => ['ktp', 'kk', 'foto_rumah_depan'],
                    'inputs' => [
                        ['key' => 'penghasilan', 'type' => 'currency', 'label' => 'Penghasilan per Bulan', 'required' => true, 'sifat' => 'cost', 'weight' => 40, 'ideal_value' => 500000],
                        ['key' => 'tanggungan', 'type' => 'number', 'label' => 'Jumlah Tanggungan', 'required' => true, 'sifat' => 'benefit', 'weight' => 30, 'ideal_value' => 5],
                        ['key' => 'kondisi_rumah', 'type' => 'select', 'label' => 'Kondisi Rumah', 'required' => true, 'sifat' => 'benefit', 'weight' => 30, 'options' => [['value' => 'Sewa', 'score' => 100], ['value' => 'Numpang', 'score' => 80], ['value' => 'Milik Sendiri', 'score' => 30]]],
                    ],
                ],
                'ai_config' => ['ktp' => ['ocr' => true, 'nlp_match' => true], 'kk' => ['ocr' => true, 'nlp_match' => true]],
                'start_date' => '2026-01-01',
                'end_date' => '2026-12-31',
                'quota_total' => 50000,
                'benefit_amount' => 300000,
                'status' => 'active',
                'is_active' => true,
            ],
            [
                'name' => 'Program Keluarga Harapan (PKH) 2026',
                'slug' => 'pkh-2026',
                'description' => 'Program bantuan bersyarat untuk keluarga miskin tahun 2026.',
                'criteria' => [
                    'targets' => ['miskin', 'ibu_hamil', 'pelajar', 'lansia', 'disabilitas'],
                    'documents' => ['ktp', 'kk', 'rapor', 'sktm'],
                    'inputs' => [
                        ['key' => 'anak_sekolah', 'type' => 'number', 'label' => 'Jumlah Anak Sekolah', 'required' => true, 'sifat' => 'benefit', 'weight' => 35, 'ideal_value' => 3],
                        ['key' => 'penghasilan', 'type' => 'currency', 'label' => 'Penghasilan per Bulan', 'required' => true, 'sifat' => 'cost', 'weight' => 35, 'ideal_value' => 1000000],
                        ['key' => 'ibu_hamil', 'type' => 'select', 'label' => 'Ada Ibu Hamil?', 'required' => true, 'sifat' => 'benefit', 'weight' => 30, 'options' => [['value' => 'Ya', 'score' => 100], ['value' => 'Tidak', 'score' => 0]]],
                    ],
                ],
                'ai_config' => ['ktp' => ['ocr' => true, 'nlp_match' => true], 'kk' => ['ocr' => true, 'nlp_match' => true]],
                'start_date' => '2026-01-01',
                'end_date' => '2026-12-31',
                'quota_total' => 100000,
                'benefit_amount' => 550000,
                'status' => 'active',
                'is_active' => true,
            ],
            [
                'name' => 'Bantuan Pangan Non Tunai (BPNT) 2026',
                'slug' => 'bpnt-2026',
                'description' => 'Bantuan pangan non tunai tahun 2026.',
                'criteria' => [
                    'targets' => ['miskin_ekstrem', 'miskin'],
                    'documents' => ['ktp', 'kk'],
                    'inputs' => [
                        ['key' => 'penghasilan', 'type' => 'currency', 'label' => 'Penghasilan per Bulan', 'required' => true, 'sifat' => 'cost', 'weight' => 50, 'ideal_value' => 800000],
                        ['key' => 'tanggungan', 'type' => 'number', 'label' => 'Jumlah Tanggungan', 'required' => true, 'sifat' => 'benefit', 'weight' => 50, 'ideal_value' => 4],
                    ],
                ],
                'ai_config' => ['ktp' => ['ocr' => true]],
                'start_date' => '2026-02-01',
                'end_date' => '2026-11-30',
                'quota_total' => 75000,
                'benefit_amount' => 200000,
                'status' => 'active',
                'is_active' => true,
            ],
            [
                'name' => 'Bantuan Rumah Tidak Layak Huni (RTLH) 2026',
                'slug' => 'rtlh-2026',
                'description' => 'Bantuan perbaikan rumah tidak layak huni tahun 2026.',
                'criteria' => [
                    'targets' => ['miskin_ekstrem', 'miskin'],
                    'documents' => ['ktp', 'kk', 'foto_rumah_depan', 'foto_rumah_dalam'],
                    'inputs' => [
                        ['key' => 'kondisi_rumah', 'type' => 'select', 'label' => 'Kondisi Rumah', 'required' => true, 'sifat' => 'benefit', 'weight' => 40, 'options' => [['value' => 'Rusak Berat', 'score' => 100], ['value' => 'Rusak Sedang', 'score' => 60], ['value' => 'Rusak Ringan', 'score' => 20]]],
                        ['key' => 'status_tanah', 'type' => 'select', 'label' => 'Status Tanah', 'required' => true, 'sifat' => 'benefit', 'weight' => 30, 'options' => [['value' => 'Milik Sendiri', 'score' => 100], ['value' => 'Sewa', 'score' => 40]]],
                        ['key' => 'penghasilan', 'type' => 'currency', 'label' => 'Penghasilan per Bulan', 'required' => true, 'sifat' => 'cost', 'weight' => 30, 'ideal_value' => 1000000],
                    ],
                ],
                'ai_config' => ['ktp' => ['ocr' => true, 'nlp_match' => true], 'foto_rumah_depan' => ['ocr' => false], 'foto_rumah_dalam' => ['ocr' => false]],
                'start_date' => '2026-03-01',
                'end_date' => '2026-10-31',
                'quota_total' => 5000,
                'benefit_amount' => 15000000,
                'status' => 'active',
                'is_active' => true,
            ],
            [
                'name' => 'Bantuan Usaha Mikro (BUM) 2026',
                'slug' => 'bum-2026',
                'description' => 'Bantuan modal usaha mikro tahun 2026.',
                'criteria' => [
                    'targets' => ['umkm', 'rentan_miskin'],
                    'documents' => ['ktp', 'kk', 'surat_usaha', 'foto_usaha'],
                    'inputs' => [
                        ['key' => 'lama_usaha', 'type' => 'number', 'label' => 'Lama Usaha (Tahun)', 'required' => true, 'sifat' => 'benefit', 'weight' => 30, 'ideal_value' => 5],
                        ['key' => 'omset', 'type' => 'currency', 'label' => 'Omset per Bulan', 'required' => true, 'sifat' => 'cost', 'weight' => 40, 'ideal_value' => 3000000],
                        ['key' => 'karyawan', 'type' => 'number', 'label' => 'Jumlah Karyawan', 'required' => true, 'sifat' => 'benefit', 'weight' => 30, 'ideal_value' => 3],
                    ],
                ],
                'ai_config' => ['ktp' => ['ocr' => true]],
                'start_date' => '2026-01-15',
                'end_date' => '2026-09-30',
                'quota_total' => 10000,
                'benefit_amount' => 5000000,
                'status' => 'active',
                'is_active' => true,
            ],
            [
                'name' => 'BIDIKMISI Daerah 2026',
                'slug' => 'bidikmisi-daerah-2026',
                'description' => 'Bantuan pendidikan untuk siswa berprestasi tahun 2026.',
                'criteria' => [
                    'targets' => ['pelajar', 'miskin', 'rentan_miskin'],
                    'documents' => ['ktp', 'kk', 'rapor'],
                    'inputs' => [
                        ['key' => 'nilai_rata', 'type' => 'decimal', 'label' => 'Nilai Rata-rata', 'required' => true, 'sifat' => 'benefit', 'weight' => 40, 'ideal_value' => 90],
                        ['key' => 'penghasilan', 'type' => 'currency', 'label' => 'Penghasilan Orang Tua', 'required' => true, 'sifat' => 'cost', 'weight' => 35, 'ideal_value' => 2000000],
                        ['key' => 'jarak_sekolah', 'type' => 'number', 'label' => 'Jarak ke Sekolah (km)', 'required' => true, 'sifat' => 'benefit', 'weight' => 25, 'ideal_value' => 10],
                    ],
                ],
                'ai_config' => ['rapor' => ['ocr' => true]],
                'start_date' => '2026-06-01',
                'end_date' => '2026-08-31',
                'quota_total' => 5000,
                'benefit_amount' => 3000000,
                'status' => 'draft',
                'is_active' => true,
            ],
            [
                'name' => 'Jaminan Kesehatan Daerah (JAMKESDA) 2026',
                'slug' => 'jamkesda-2026',
                'description' => 'Program jaminan kesehatan daerah tahun 2026.',
                'criteria' => [
                    'targets' => ['miskin_ekstrem', 'miskin', 'lansia', 'disabilitas'],
                    'documents' => ['ktp', 'kk', 'sktm'],
                    'inputs' => [
                        ['key' => 'penghasilan', 'type' => 'currency', 'label' => 'Penghasilan per Bulan', 'required' => true, 'sifat' => 'cost', 'weight' => 50, 'ideal_value' => 1500000],
                        ['key' => 'penyakit_kronis', 'type' => 'select', 'label' => 'Punya Penyakit Kronis?', 'required' => true, 'sifat' => 'benefit', 'weight' => 50, 'options' => [['value' => 'Ya', 'score' => 100], ['value' => 'Tidak', 'score' => 10]]],
                    ],
                ],
                'ai_config' => ['ktp' => ['ocr' => true]],
                'start_date' => '2026-01-01',
                'end_date' => '2026-12-31',
                'quota_total' => 30000,
                'benefit_amount' => 500000,
                'status' => 'active',
                'is_active' => true,
            ],
            [
                'name' => 'BLT Lansia 2026',
                'slug' => 'blt-lansia-2026',
                'description' => 'Bantuan khusus lansia tahun 2026.',
                'criteria' => [
                    'targets' => ['lansia', 'miskin_ekstrem', 'miskin'],
                    'documents' => ['ktp', 'kk'],
                    'inputs' => [
                        ['key' => 'usia', 'type' => 'number', 'label' => 'Usia', 'required' => true, 'sifat' => 'benefit', 'weight' => 50, 'ideal_value' => 80],
                        ['key' => 'penghasilan', 'type' => 'currency', 'label' => 'Penghasilan per Bulan', 'required' => true, 'sifat' => 'cost', 'weight' => 50, 'ideal_value' => 500000],
                    ],
                ],
                'start_date' => '2026-01-01',
                'end_date' => '2026-12-31',
                'quota_total' => 15000,
                'benefit_amount' => 400000,
                'status' => 'active',
                'is_active' => true,
            ],
            [
                'name' => 'BLT Disabilitas 2026',
                'slug' => 'blt-disabilitas-2026',
                'description' => 'Bantuan khusus disabilitas tahun 2026.',
                'criteria' => [
                    'targets' => ['disabilitas', 'miskin_ekstrem', 'miskin'],
                    'documents' => ['ktp', 'kk', 'sktm'],
                    'inputs' => [
                        ['key' => 'jenis_disabilitas', 'type' => 'select', 'label' => 'Jenis Disabilitas', 'required' => true, 'sifat' => 'benefit', 'weight' => 40, 'options' => [['value' => 'Berat', 'score' => 100], ['value' => 'Sedang', 'score' => 60], ['value' => 'Ringan', 'score' => 30]]],
                        ['key' => 'penghasilan', 'type' => 'currency', 'label' => 'Penghasilan per Bulan', 'required' => true, 'sifat' => 'cost', 'weight' => 60, 'ideal_value' => 500000],
                    ],
                ],
                'start_date' => '2026-01-01',
                'end_date' => '2026-12-31',
                'quota_total' => 5000,
                'benefit_amount' => 600000,
                'status' => 'active',
                'is_active' => true,
            ],
            [
                'name' => 'Bansos Bencana Alam 2026',
                'slug' => 'bansos-bencana-2026',
                'description' => 'Bantuan korban bencana alam tahun 2026.',
                'criteria' => [
                    'targets' => ['miskin_ekstrem', 'miskin', 'rentan_miskin'],
                    'documents' => ['ktp', 'kk', 'foto_rumah_depan'],
                    'inputs' => [
                        ['key' => 'kerusakan', 'type' => 'select', 'label' => 'Tingkat Kerusakan', 'required' => true, 'sifat' => 'benefit', 'weight' => 60, 'options' => [['value' => 'Berat', 'score' => 100], ['value' => 'Sedang', 'score' => 60], ['value' => 'Ringan', 'score' => 20]]],
                        ['key' => 'penghasilan', 'type' => 'currency', 'label' => 'Penghasilan per Bulan', 'required' => true, 'sifat' => 'cost', 'weight' => 40, 'ideal_value' => 2000000],
                    ],
                ],
                'start_date' => '2026-01-01',
                'end_date' => '2026-12-31',
                'quota_total' => 3000,
                'benefit_amount' => 5000000,
                'status' => 'active',
                'is_active' => true,
            ],
            [
                'name' => 'Bantuan Modal Tani 2026',
                'slug' => 'bantuan-tani-2026',
                'description' => 'Bantuan modal pertanian tahun 2026.',
                'criteria' => [
                    'targets' => ['miskin', 'rentan_miskin'],
                    'documents' => ['ktp', 'kk', 'surat_usaha'],
                    'inputs' => [
                        ['key' => 'luas_lahan', 'type' => 'decimal', 'label' => 'Luas Lahan (Hektar)', 'required' => true, 'sifat' => 'benefit', 'weight' => 40, 'ideal_value' => 2],
                        ['key' => 'penghasilan', 'type' => 'currency', 'label' => 'Penghasilan per Bulan', 'required' => true, 'sifat' => 'cost', 'weight' => 35, 'ideal_value' => 3000000],
                        ['key' => 'pengalaman', 'type' => 'number', 'label' => 'Pengalaman Bertani (Tahun)', 'required' => true, 'sifat' => 'benefit', 'weight' => 25, 'ideal_value' => 10],
                    ],
                ],
                'start_date' => '2026-03-01',
                'end_date' => '2026-09-30',
                'quota_total' => 8000,
                'benefit_amount' => 7000000,
                'status' => 'active',
                'is_active' => true,
            ],
            [
                'name' => 'Bantuan Modal Nelayan 2026',
                'slug' => 'bantuan-nelayan-2026',
                'description' => 'Bantuan modal nelayan tahun 2026.',
                'criteria' => [
                    'targets' => ['miskin', 'rentan_miskin'],
                    'documents' => ['ktp', 'kk', 'surat_usaha'],
                    'inputs' => [
                        ['key' => 'jenis_perahu', 'type' => 'select', 'label' => 'Jenis Perahu', 'required' => true, 'sifat' => 'benefit', 'weight' => 40, 'options' => [['value' => 'Tanpa Perahu', 'score' => 100], ['value' => 'Sewa', 'score' => 70], ['value' => 'Milik Sendiri', 'score' => 30]]],
                        ['key' => 'penghasilan', 'type' => 'currency', 'label' => 'Penghasilan per Bulan', 'required' => true, 'sifat' => 'cost', 'weight' => 35, 'ideal_value' => 3000000],
                        ['key' => 'pengalaman', 'type' => 'number', 'label' => 'Pengalaman Melaut (Tahun)', 'required' => true, 'sifat' => 'benefit', 'weight' => 25, 'ideal_value' => 10],
                    ],
                ],
                'start_date' => '2026-03-01',
                'end_date' => '2026-09-30',
                'quota_total' => 5000,
                'benefit_amount' => 8000000,
                'status' => 'active',
                'is_active' => true,
            ],
            [
                'name' => 'PKH Graduasi 2026',
                'slug' => 'pkh-graduasi-2026',
                'description' => 'Program graduasi PKH tahun 2026.',
                'criteria' => [
                    'targets' => ['rentan_miskin'],
                    'documents' => ['ktp', 'kk', 'surat_usaha'],
                    'inputs' => [
                        ['key' => 'lama_pkh', 'type' => 'number', 'label' => 'Lama Terdaftar PKH (Tahun)', 'required' => true, 'sifat' => 'benefit', 'weight' => 40, 'ideal_value' => 5],
                        ['key' => 'penghasilan', 'type' => 'currency', 'label' => 'Penghasilan per Bulan', 'required' => true, 'sifat' => 'cost', 'weight' => 60, 'ideal_value' => 2000000],
                    ],
                ],
                'start_date' => '2026-04-01',
                'end_date' => '2026-12-31',
                'quota_total' => 2000,
                'benefit_amount' => 10000000,
                'status' => 'active',
                'is_active' => true,
            ],
            // ==========================================
            // PROGRAM HISTORIS (COMPLETED)
            // ==========================================
            [
                'name' => 'Bansos COVID-19',
                'slug' => 'bansos-covid19',
                'description' => 'Program bantuan selama masa pandemi COVID-19 (2022-2023).',
                'criteria' => ['targets' => ['miskin_ekstrem', 'miskin', 'rentan_miskin'], 'documents' => ['ktp', 'kk'], 'inputs' => [['key' => 'penghasilan', 'type' => 'currency', 'label' => 'Penghasilan', 'required' => true, 'sifat' => 'cost', 'weight' => 100, 'ideal_value' => 1500000]]],
                'start_date' => '2022-01-01',
                'end_date' => '2023-12-31',
                'quota_total' => 200000,
                'benefit_amount' => 600000,
                'status' => 'completed',
                'is_active' => false,
            ],
            [
                'name' => 'Bansos Banjir Kalsel 2024',
                'slug' => 'bansos-banjir-2024',
                'description' => 'Bantuan darurat banjir besar Kalsel 2024.',
                'criteria' => ['targets' => ['miskin_ekstrem', 'miskin', 'rentan_miskin'], 'documents' => ['ktp', 'kk', 'foto_rumah_depan'], 'inputs' => [['key' => 'kerusakan', 'type' => 'select', 'label' => 'Tingkat Kerusakan', 'required' => true, 'sifat' => 'benefit', 'weight' => 100, 'options' => [['value' => 'Berat', 'score' => 100], ['value' => 'Sedang', 'score' => 60], ['value' => 'Ringan', 'score' => 20]]]]],
                'start_date' => '2024-01-15',
                'end_date' => '2024-06-30',
                'quota_total' => 50000,
                'benefit_amount' => 2000000,
                'status' => 'completed',
                'is_active' => false,
            ],
            // ==========================================
            // PROGRAM 2025 (CLOSED - SUDAH LEWAT)
            // ==========================================
            [
                'name' => 'BLT Dana Desa 2025',
                'slug' => 'blt-dana-desa-2025',
                'description' => 'BLT Dana Desa tahun 2025 (selesai).',
                'criteria' => ['targets' => ['miskin_ekstrem', 'miskin'], 'documents' => ['ktp', 'kk'], 'inputs' => [['key' => 'penghasilan', 'type' => 'currency', 'label' => 'Penghasilan', 'required' => true, 'sifat' => 'cost', 'weight' => 100, 'ideal_value' => 500000]]],
                'start_date' => '2025-01-01',
                'end_date' => '2025-12-31',
                'quota_total' => 50000,
                'benefit_amount' => 300000,
                'status' => 'closed',
                'is_active' => false,
            ],
        ];

        foreach ($programs as $data) {
            AssistanceProgram::updateOrCreate(['slug' => $data['slug']], $data);
        }

        $this->command->info('✅ ' . count($programs) . ' program bansos created!');
        $this->command->info('📊 Active: ' . AssistanceProgram::where('status', 'active')->count());
        $this->command->info('📋 Draft: ' . AssistanceProgram::where('status', 'draft')->count());
        $this->command->info('🔒 Closed: ' . AssistanceProgram::where('status', 'closed')->count());
        $this->command->info('✅ Completed: ' . AssistanceProgram::where('status', 'completed')->count());
    }
}