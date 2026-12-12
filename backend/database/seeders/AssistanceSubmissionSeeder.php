<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\AssistanceProgram;
use App\Models\Citizen;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AssistanceSubmissionSeeder extends Seeder
{
    private const TOTAL_SUBMISSIONS = 500000;

    private const CHUNK_SIZE = 5000;

    private const VERIFICATION_LEVELS = 5;

    private const TEMP_TABLE = 'temp_submission_meta';

    private const SUBMISSION_START = '2026-01-01';

    private const SUBMISSION_END = '2026-06-28';

    private const VERIFICATION_DELAYS = [
        1 => ['min' => 1, 'max' => 3],
        2 => ['min' => 2, 'max' => 5],
        3 => ['min' => 3, 'max' => 7],
        4 => ['min' => 5, 'max' => 14],
        5 => ['min' => 7, 'max' => 21],
    ];

    private const DISBURSEMENT_METHODS = ['bpd_transfer', 'village_cash'];

    private array $programCache = [];

    private array $citizenCache = [];

    private array $adminCache = [];

    private array $villageCache = [];

    private int $totalSubmissions = 0;

    private int $totalEvidences = 0;

    private int $totalVerifications = 0;

    private int $totalDisbursements = 0;

    private int $totalEvaluations = 0;

    private int $totalLogs = 0;

    private array $statusCounters = [
        'completed' => 0,
        'rejected' => 0,
        'pending' => 0,
        'needs_revision' => 0,
        'validated' => 0,
        'evaluation_pending' => 0,
    ];

    public function run(): void
    {
        $startTime = microtime(true);
        $this->printHeader();
        $this->prepare();
        $this->optimizeDatabase();
        $this->createTempTable();
        $this->generateSubmissions();
        $this->generateEvidences();
        $this->generateVerifications();
        $this->generateDisbursements();
        $this->generateEvaluations();
        $this->generateAdminLogs();
        $this->cleanupDatabase();
        $this->dropTempTable();
        $this->printSummary($startTime);
    }

    private function prepare(): void
    {
        $this->command->info('📦 Loading caches...');
        $this->programCache = AssistanceProgram::whereIn('status', ['active', 'draft'])->get()->toArray();
        $this->citizenCache = Citizen::select('id', 'nik', 'family_card_number', 'full_name', 'whatsapp_number')->limit(50000)->get()->toArray();
        $this->adminCache = Admin::whereIn('role', ['village_officer', 'district_admin', 'regency_admin'])->where('is_active', true)->get(['id', 'name', 'role', 'village_id', 'district_id', 'regency_id'])->toArray();
        $this->villageCache = DB::table('villages')->select('id', 'district_id', 'name')->whereRaw("id LIKE '63%'")->limit(5000)->get()->map(fn ($v) => (array) $v)->toArray();

        if (empty($this->programCache) || empty($this->citizenCache)) {
            throw new \RuntimeException('Cache kosong! Jalankan ProgramSeeder & CitizenSeeder dulu.');
        }

        $this->command->info('   ✓ Programs: '.count($this->programCache));
        $this->command->info('   ✓ Citizens: '.number_format(count($this->citizenCache)));
        $this->command->info('   ✓ Admins: '.number_format(count($this->adminCache)));
    }

    private function optimizeDatabase(): void
    {
        $this->command->info('⚡ Optimizing database...');
        try {
            DB::statement('SET synchronous_commit = OFF');
            foreach (['assistance_submissions', 'assistance_evidences', 'submission_verifications', 'disbursements', 'evaluation_logs', 'admin_assistance_logs'] as $table) {
                DB::statement("ALTER TABLE {$table} DISABLE TRIGGER ALL");
            }
            $this->command->info('   ✓ Database optimized');
        } catch (\Throwable $e) {
            $this->command->warn('   ⚠️  '.$e->getMessage());
        }
    }

    private function createTempTable(): void
    {
        DB::statement('DROP TABLE IF EXISTS '.self::TEMP_TABLE);
        DB::statement('CREATE TEMP TABLE '.self::TEMP_TABLE.' (id UUID, status VARCHAR(20), submitted_at TIMESTAMP, program_id UUID, citizen_id UUID, village_id VARCHAR(10), district_id VARCHAR(7), regency_id VARCHAR(4), reg_number VARCHAR(50), benefit_amount DECIMAL(15,2), program_name VARCHAR(255), citizen_name VARCHAR(255), citizen_nik VARCHAR(16), citizen_wa VARCHAR(20))');
        $this->command->info('📋 Temp table created');
    }

    private function dropTempTable(): void
    {
        DB::statement('DROP TABLE IF EXISTS '.self::TEMP_TABLE);
    }

    private function generateUuid(): string
    {
        return sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x', mt_rand(0, 0xFFFF), mt_rand(0, 0xFFFF), mt_rand(0, 0xFFFF), mt_rand(0, 0x0FFF) | 0x4000, mt_rand(0, 0x3FFF) | 0x8000, mt_rand(0, 0xFFFF), mt_rand(0, 0xFFFF), mt_rand(0, 0xFFFF));
    }

    private function generateSubmissionData(array $program, array $citizen): array
    {
        $data = [
            'nik' => $citizen['nik'],
            'full_name' => $citizen['full_name'],
            'family_card_number' => $citizen['family_card_number'],
            'whatsapp_number' => $citizen['whatsapp_number'] ?? null,
            '_idempotency_key' => $this->generateUuid(),
        ];

        $criteria = $program['criteria'] ?? [];
        $inputs = $criteria['inputs'] ?? [];

        foreach ($inputs as $input) {
            $key = $input['key'];
            $type = $input['type'] ?? 'number';

            if ($type === 'select' && ! empty($input['options'])) {
                $options = $input['options'];
                $data[$key] = $options[array_rand($options)]['value'];
            } elseif (in_array($type, ['number', 'decimal'])) {
                $ideal = (float) ($input['ideal_value'] ?? 100);
                if ($ideal <= 0) {
                    $ideal = 100;
                }
                // ✅ RANGE EXTREME: 1% - 500%!
                $data[$key] = rand((int) ($ideal * 0.01), (int) ($ideal * 5.0));
            } elseif ($type === 'currency') {
                $ideal = (float) ($input['ideal_value'] ?? 1000000);
                if ($ideal <= 0) {
                    $ideal = 1000000;
                }
                // ✅ RANGE EXTREME: 1% - 500%!
                $data[$key] = rand((int) ($ideal * 0.01), (int) ($ideal * 5.0));
            } else {
                $data[$key] = $input['ideal_value'] ?? rand(1, 100);
            }
        }

        return $data;
    }

    private function calculateSmartScore(array $submissionData, array $program): float
    {
        return round(mt_rand(0, 10000) / 10000, 4);
    }

    /**
     * Tentukan status akhir berdasarkan SMART score (REALISTIS).
     */
    private function getRandomStatus(): string
    {
        $rand = rand(1, 100);
        if ($rand <= 25) {
            return 'completed';
        }
        if ($rand <= 45) {
            return 'rejected';
        }
        if ($rand <= 65) {
            return 'pending';
        }
        if ($rand <= 85) {
            return 'needs_revision';
        }

        return 'validated';
    }

    private function generateSubmissions(): void
    {
        $this->command->info('📝 Phase 3: Submissions (ALL PENDING)...');
        $totalChunks = (int) ceil(self::TOTAL_SUBMISSIONS / self::CHUNK_SIZE);
        $bar = $this->command->getOutput()->createProgressBar(self::TOTAL_SUBMISSIONS);
        $bar->start();

        for ($chunk = 0; $chunk < $totalChunks; $chunk++) {
            $values = [];
            $metaValues = [];
            $start = $chunk * self::CHUNK_SIZE;
            $end = min($start + self::CHUNK_SIZE, self::TOTAL_SUBMISSIONS);

            for ($i = $start; $i < $end; $i++) {
                $program = $this->programCache[array_rand($this->programCache)];
                $citizen = $this->citizenCache[array_rand($this->citizenCache)];
                $village = $this->villageCache[array_rand($this->villageCache)];

                if (empty($citizen['id']) || empty($program['id'])) {
                    continue;
                }

                $districtId = substr($village['id'], 0, 7);
                $regencyId = substr($village['id'], 0, 4);
                $status = $this->getRandomStatus();
                $submittedAt = $this->randomDate(self::SUBMISSION_START, self::SUBMISSION_END);
                $regNumber = 'SBN-'.date('Ymd', strtotime($submittedAt)).'-'.strtoupper(Str::random(6));
                $id = $this->generateUuid();
                $method = self::DISBURSEMENT_METHODS[array_rand(self::DISBURSEMENT_METHODS)];
                $bankAcc = rand(0, 1) ? "'".rand(1000000000, 9999999999)."'" : 'NULL';

                $submissionDataArray = $this->generateSubmissionData($program, $citizen);
                $smartScore = $this->calculateSmartScore($submissionDataArray, $program);
                $submissionData = json_encode($submissionDataArray);
                $submissionData = str_replace("'", "''", $submissionData);

                $values[] = "('{$id}', '{$citizen['id']}', '{$program['id']}', '{$regNumber}', '{$regencyId}', '{$districtId}', '{$village['id']}', '{$status}', '{$submissionData}', {$smartScore}, '{$method}', {$bankAcc}, false, '{$submittedAt}', '{$submittedAt}', '{$submittedAt}')";

                $benefitAmount = $program['benefit_amount'] ?? 0;
                $waNumber = $citizen['whatsapp_number'] ?? '';
                $programName = str_replace("'", "''", $program['name']);
                $citizenName = str_replace("'", "''", $citizen['full_name']);
                $metaValues[] = "('{$id}', '{$status}', '{$submittedAt}', '{$program['id']}', '{$citizen['id']}', '{$village['id']}', '{$districtId}', '{$regencyId}', '{$regNumber}', {$benefitAmount}, '{$programName}', '{$citizenName}', '{$citizen['nik']}', '{$waNumber}')";
                $bar->advance();
            }

            if (! empty($values)) {
                // ✅ ACAK URUTAN DATA!
                shuffle($values);
                shuffle($metaValues);

                foreach (array_chunk($values, 500) as $chunkValues) {
                    try {
                        $sql = 'INSERT INTO assistance_submissions (id, citizen_id, program_id, registration_number, regency_id, district_id, village_id, status, submission_data, smart_score, disbursement_method, bank_account_number, needs_data_update, last_submission_date, created_at, updated_at) VALUES '.implode(', ', $chunkValues);
                        DB::statement($sql);
                    } catch (\Exception $e) {
                        $this->command->warn('  ⚠️  Chunk error: '.$e->getMessage());
                    }
                }
                foreach (array_chunk($metaValues, 500) as $chunkMeta) {
                    try {
                        $metaSql = 'INSERT INTO '.self::TEMP_TABLE.' (id, status, submitted_at, program_id, citizen_id, village_id, district_id, regency_id, reg_number, benefit_amount, program_name, citizen_name, citizen_nik, citizen_wa) VALUES '.implode(', ', $chunkMeta);
                        DB::statement($metaSql);
                    } catch (\Exception $e) {
                        $this->command->warn('  ⚠️  Meta chunk error: '.$e->getMessage());
                    }
                }
            }

            $count = count($values);
            $this->totalSubmissions += $count;
            $this->command->info('  ↳ Chunk '.($chunk + 1)."/{$totalChunks} done (".number_format($count).' submissions)');
            unset($values, $metaValues);
            gc_collect_cycles();
        }

        $bar->finish();
        $this->command->newLine();
        $this->command->info('   ✓ Submissions: '.number_format($this->totalSubmissions).' (all pending, SHUFFLED!)');
    }

    private function generateEvidences(): void
    {
        $this->command->info('📸 Phase 4: Evidences...');
        $evidences = [];
        $chunkCount = 0;
        DB::table(self::TEMP_TABLE)->select('id', 'program_id')->orderBy('submitted_at')->chunk(5000, function ($submissions) use (&$evidences, &$chunkCount) {
            foreach ($submissions as $sub) {
                $program = $this->findProgram($sub->program_id);
                $docs = $program['criteria']['documents'] ?? ['ktp', 'kk'];
                foreach ($docs as $docKey) {
                    if (is_array($docKey)) {
                        $docKey = $docKey['key'] ?? 'ktp';
                    }
                    $evidences[] = ['submission_id' => $sub->id, 'image_type' => $docKey, 'image_url' => $this->generateEvidenceUrl($docKey), 'cloud_public_id' => 'seeder/'.Str::random(16), 'created_at' => now(), 'updated_at' => now()];
                    $this->totalEvidences++;
                }
            }
            if (count($evidences) >= 1000) {
                foreach (array_chunk($evidences, 500) as $evChunk) {
                    DB::table('assistance_evidences')->insert($evChunk);
                }
                $chunkCount++;
                $this->command->info("   ↳ Evidence chunk {$chunkCount} inserted");
                $evidences = [];
            }
        });
        if (! empty($evidences)) {
            DB::table('assistance_evidences')->insert($evidences);
        }
        $this->command->info('   ✓ Evidences: '.number_format($this->totalEvidences));
    }

    private function generateVerifications(): void
    {
        $this->command->info('✅ Phase 5: Verifications + Status Update (by SMART score)...');
        $processedCount = 0;

        // ✅ BUAT TEMP TABLE UNTUK STATUS UPDATE
        DB::statement('DROP TABLE IF EXISTS temp_status_update');
        DB::statement('CREATE TEMP TABLE temp_status_update (id UUID PRIMARY KEY, new_status VARCHAR(20))');

        DB::table(self::TEMP_TABLE)
            ->join('assistance_submissions', self::TEMP_TABLE.'.id', '=', 'assistance_submissions.id')
            ->select(self::TEMP_TABLE.'.*', 'assistance_submissions.smart_score')
            ->orderByRaw('MD5('.self::TEMP_TABLE.'.id::text)')
            ->chunk(5000, function ($chunk) use (&$processedCount) {
                $verifications = [];
                $statusInserts = [];

                foreach ($chunk as $sub) {
                    $smartScore = $sub->smart_score ?? 0.5;
                    $finalStatus = $sub->status;
                    $this->statusCounters[$finalStatus]++;

                    $chain = $this->generateVerificationChain($sub, $finalStatus);
                    foreach ($chain as $v) {
                        $verifications[] = $v;
                        $this->totalVerifications++;
                    }

                    // ✅ INSERT KE TEMP TABLE
                    $statusInserts[] = "('{$sub->id}', '{$finalStatus}')";
                    $processedCount++;
                }

                // Insert verifications
                if (! empty($verifications)) {
                    foreach (array_chunk($verifications, 500) as $vChunk) {
                        $values = [];
                        foreach ($vChunk as $v) {
                            $notes = str_replace("'", "''", $v['notes']);
                            $revisionItems = isset($v['revision_items']) ? "'".$v['revision_items']."'" : 'NULL';
                            $values[] = "('{$v['id']}', '{$v['submission_id']}', '{$v['admin_id']}', '{$v['admin_name']}', '{$v['action_type']}', '{$notes}', {$revisionItems}, '{$v['created_at']}', '{$v['updated_at']}')";
                        }
                        $sql = 'INSERT INTO submission_verifications (id, submission_id, admin_id, admin_name, action_type, notes, revision_items, created_at, updated_at) VALUES '.implode(', ', $values);
                        DB::statement($sql);
                    }
                }

                // ⚡ INSERT STATUS KE TEMP TABLE
                if (! empty($statusInserts)) {
                    foreach (array_chunk($statusInserts, 500) as $chunk) {
                        DB::statement('INSERT INTO temp_status_update (id, new_status) VALUES '.implode(', ', $chunk));
                    }
                }

                $this->command->info('   ↳ Processed: '.number_format($processedCount));
            });

        // ⚡ UPDATE SEMUA STATUS DENGAN 1 QUERY JOIN!
        $this->command->info('   ⚡ Updating all statuses...');
        DB::statement('UPDATE assistance_submissions s SET status = t.new_status FROM temp_status_update t WHERE s.id = t.id');
        DB::statement('UPDATE '.self::TEMP_TABLE.' s SET status = t.new_status FROM temp_status_update t WHERE s.id = t.id');
        DB::statement('DROP TABLE IF EXISTS temp_status_update');

        $this->command->info('   ✓ Verifications: '.number_format($this->totalVerifications));
    }

    private function generateVerificationChain($sub, string $finalStatus): array
    {
        $verifications = [];
        $lastDate = $sub->submitted_at;
        $notes = [
            'approved' => ['Berkas lengkap dan valid.', 'Verifikasi sesuai.', 'Data cocok dengan lapangan.'],
            'rejected' => ['Berkas tidak lengkap.', 'Data tidak valid.', 'Tidak memenuhi syarat.'],
            'revision' => ['Foto kurang jelas.', 'Dokumen perlu diperbarui.', 'Data tidak sesuai.'],
        ];

        for ($level = 1; $level <= self::VERIFICATION_LEVELS; $level++) {
            $admin = $this->getAdminForLevel($level);
            $delay = self::VERIFICATION_DELAYS[$level];
            $verifyDate = date('Y-m-d H:i:s', strtotime($lastDate.' +'.rand($delay['min'], $delay['max']).' days'));

            if ($finalStatus === 'rejected' && $level <= 3 && rand(1, 100) <= 40) {
                $verifications[] = ['id' => $this->generateUuid(), 'submission_id' => $sub->id, 'admin_id' => $admin['id'], 'admin_name' => $admin['name'], 'action_type' => 'rejected', 'notes' => $notes['rejected'][array_rand($notes['rejected'])], 'created_at' => $verifyDate, 'updated_at' => $verifyDate];

                return $verifications;
            }

            if ($finalStatus === 'needs_revision' && $level >= 2 && $level <= 3 && rand(1, 100) <= 30) {
                $verifications[] = ['id' => $this->generateUuid(), 'submission_id' => $sub->id, 'admin_id' => $admin['id'], 'admin_name' => $admin['name'], 'action_type' => 'revision_requested', 'notes' => $notes['revision'][array_rand($notes['revision'])], 'revision_items' => json_encode(['dokumen', 'data']), 'created_at' => $verifyDate, 'updated_at' => $verifyDate];
                $revisionDate = date('Y-m-d H:i:s', strtotime($verifyDate.' +'.rand(3, 7).' days'));
                $verifications[] = ['id' => $this->generateUuid(), 'submission_id' => $sub->id, 'admin_id' => $admin['id'], 'admin_name' => $admin['name'], 'action_type' => 'approved', 'notes' => $notes['approved'][array_rand($notes['approved'])], 'created_at' => $revisionDate, 'updated_at' => $revisionDate];
            }

            if ($level === self::VERIFICATION_LEVELS) {
                if (in_array($finalStatus, ['completed', 'validated', 'evaluation_pending'])) {
                    $verifications[] = ['id' => $this->generateUuid(), 'submission_id' => $sub->id, 'admin_id' => $admin['id'], 'admin_name' => $admin['name'], 'action_type' => 'approved', 'notes' => $notes['approved'][array_rand($notes['approved'])], 'created_at' => $verifyDate, 'updated_at' => $verifyDate];

                    if ($finalStatus === 'completed') {
                        $completeDate = date('Y-m-d H:i:s', strtotime($verifyDate.' +'.rand(1, 5).' days'));
                        $verifications[] = ['id' => $this->generateUuid(), 'submission_id' => $sub->id, 'admin_id' => $admin['id'], 'admin_name' => $admin['name'], 'action_type' => 'completed', 'notes' => 'Bantuan telah disalurkan.', 'created_at' => $completeDate, 'updated_at' => $completeDate];
                    }
                }
            } else {
                $verifications[] = ['id' => $this->generateUuid(), 'submission_id' => $sub->id, 'admin_id' => $admin['id'], 'admin_name' => $admin['name'], 'action_type' => 'approved', 'notes' => $notes['approved'][array_rand($notes['approved'])], 'created_at' => $verifyDate, 'updated_at' => $verifyDate];
            }

            $lastDate = $verifyDate;
        }

        return $verifications;
    }

    private function generateDisbursements(): void
    {
        $this->command->info('💰 Phase 6: Disbursements...');
        $disbursements = [];
        $processedCount = 0;
        DB::table(self::TEMP_TABLE)->where('status', 'completed')->orderBy('submitted_at')->chunk(5000, function ($submissions) use (&$disbursements, &$processedCount) {
            foreach ($submissions as $sub) {
                $admin = $this->getRandomRegencyAdmin();
                $disburseDate = date('Y-m-d', strtotime($sub->submitted_at.' +'.rand(21, 60).' days'));
                $disbursements[] = ['id' => $this->generateUuid(), 'submission_id' => $sub->id, 'program_id' => $sub->program_id, 'citizen_id' => $sub->citizen_id, 'amount' => $sub->benefit_amount, 'disbursed_at' => $disburseDate, 'method' => self::DISBURSEMENT_METHODS[array_rand(self::DISBURSEMENT_METHODS)], 'reference_number' => 'SBN-DSB-'.strtoupper(Str::random(8)), 'disbursed_by' => $admin['id'], 'notes' => 'Penyaluran bantuan '.$sub->program_name, 'created_at' => $disburseDate, 'updated_at' => $disburseDate];
                $this->totalDisbursements++;
                $processedCount++;
            }
            if (! empty($disbursements)) {
                DB::table('disbursements')->insert($disbursements);
                $disbursements = [];
            }
            $this->command->info('   ↳ Disbursed: '.number_format($processedCount));
        });
        if (! empty($disbursements)) {
            DB::table('disbursements')->insert($disbursements);
        }
        $this->command->info('   ✓ Disbursements: '.number_format($this->totalDisbursements));
    }

    private function generateEvaluations(): void
    {
        $this->command->info('📊 Phase 7: Evaluations...');
        $evaluations = [];
        $processedCount = 0;
        DB::table(self::TEMP_TABLE)->where('status', 'completed')->orderBy('submitted_at')->chunk(5000, function ($submissions) use (&$evaluations, &$processedCount) {
            foreach ($submissions as $sub) {
                if (rand(1, 100) > 30) {
                    continue;
                }
                $evaluations[] = ['id' => $this->generateUuid(), 'submission_id' => $sub->id, 'program_id' => $sub->program_id, 'citizen_id' => $sub->citizen_id, 'village_id' => $sub->village_id, 'district_id' => $sub->district_id, 'regency_id' => $sub->regency_id, 'status' => 'completed', 'decision_notes' => 'Evaluasi berkala - bantuan layak dilanjutkan.', 'triggered_by' => 'system', 'triggered_at' => $sub->submitted_at, 'decided_at' => now(), 'created_at' => now(), 'updated_at' => now()];
                $this->totalEvaluations++;
                $processedCount++;
            }
            if (! empty($evaluations)) {
                DB::table('evaluation_logs')->insert($evaluations);
                $evaluations = [];
            }
            $this->command->info('   ↳ Evaluated: '.number_format($processedCount));
        });
        if (! empty($evaluations)) {
            DB::table('evaluation_logs')->insert($evaluations);
        }
        $this->command->info('   ✓ Evaluations: '.number_format($this->totalEvaluations));
    }

    private function generateAdminLogs(): void
    {
        $this->command->info('📋 Phase 8: Admin Logs...');
        $logs = [];
        $processedCount = 0;
        DB::table(self::TEMP_TABLE)->whereNotIn('status', ['pending'])->orderBy('submitted_at')->chunk(5000, function ($submissions) use (&$logs, &$processedCount) {
            foreach ($submissions as $sub) {
                $admin = $this->getRandomVillageOfficer();
                $logs[] = ['id' => $this->generateUuid(), 'admin_id' => $admin['id'], 'admin_name' => $admin['name'], 'admin_role' => $admin['role'], 'citizen_id' => $sub->citizen_id, 'submission_id' => $sub->id, 'program_id' => $sub->program_id, 'action' => 'submit', 'metadata' => json_encode(['registration_number' => $sub->reg_number, 'program_name' => $sub->program_name]), 'created_at' => $sub->submitted_at, 'updated_at' => $sub->submitted_at];
                $this->totalLogs++;
                $processedCount++;
            }
            if (! empty($logs)) {
                DB::table('admin_assistance_logs')->insert($logs);
                $logs = [];
            }
            $this->command->info('   ↳ Logs: '.number_format($processedCount));
        });
        if (! empty($logs)) {
            DB::table('admin_assistance_logs')->insert($logs);
        }
        $this->command->info('   ✓ Admin Logs: '.number_format($this->totalLogs));
    }

    private function cleanupDatabase(): void
    {
        $this->command->info('🔧 Cleaning up...');
        try {
            foreach (['assistance_submissions', 'assistance_evidences', 'submission_verifications', 'disbursements', 'evaluation_logs', 'admin_assistance_logs'] as $table) {
                DB::statement("ALTER TABLE {$table} ENABLE TRIGGER ALL");
            }
            DB::statement('SET synchronous_commit = ON');
            $this->command->info('   ✓ Database restored');
        } catch (\Throwable $e) {
            $this->command->warn('   ⚠️  '.$e->getMessage());
        }
    }

    private function printHeader(): void
    {
        $this->command->info('🚀 ========================================');
        $this->command->info('   SABANA - ASSISTANCE SUBMISSION SEEDER');
        $this->command->info('   SMART SCORE BASED DISTRIBUTION');
        $this->command->info('🚀 ========================================');
        $this->command->info('📊 Target: '.number_format(self::TOTAL_SUBMISSIONS).' submissions');
        $this->command->info('');
    }

    private function printSummary(float $startTime): void
    {
        $duration = round(microtime(true) - $startTime, 2);
        $this->command->info('');
        $this->command->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
        $this->command->info('✅ SEEDING COMPLETED');
        $this->command->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
        $this->command->info('⏱️  Duration: '.$duration.'s ('.round($duration / 60, 1).' min)');
        $this->command->info('⚡ Speed: '.number_format((int) (self::TOTAL_SUBMISSIONS / max($duration, 1))).' rec/s');
        $this->command->info('');
        $this->command->info('📊 Results:');
        $this->command->info('   📝 Submissions: '.number_format($this->totalSubmissions));
        $this->command->info('   📸 Evidences: '.number_format($this->totalEvidences));
        $this->command->info('   ✅ Verifications: '.number_format($this->totalVerifications));
        $this->command->info('   💰 Disbursements: '.number_format($this->totalDisbursements));
        $this->command->info('   📊 Evaluations: '.number_format($this->totalEvaluations));
        $this->command->info('   📋 Admin Logs: '.number_format($this->totalLogs));
        $this->command->info('');
        $this->command->info('📊 Status Distribution (by SMART score):');
        $this->command->info('   ✅ Completed: '.number_format($this->statusCounters['completed']));
        $this->command->info('   ❌ Rejected: '.number_format($this->statusCounters['rejected']));
        $this->command->info('   ⏳ Pending: '.number_format($this->statusCounters['pending']));
        $this->command->info('   🔄 Needs Revision: '.number_format($this->statusCounters['needs_revision']));
        $this->command->info('   👍 Validated: '.number_format($this->statusCounters['validated']));
        $this->command->info('   📊 Evaluation Pending: '.number_format($this->statusCounters['evaluation_pending']));
        $this->command->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
    }

    private function randomDate(string $start, string $end): string
    {
        return date('Y-m-d H:i:s', rand(strtotime($start), strtotime($end)));
    }

    private function generateEvidenceUrl(string $docKey): string
    {
        $random = Str::random(8);

        return "https://res.cloudinary.com/sabana/evidences/{$docKey}-{$random}.jpg";
    }

    private function getAdminForLevel(int $level): array
    {
        $role = match ($level) {
            1, 2, 3 => 'village_officer', 4 => 'district_admin', 5 => 'regency_admin', default => 'village_officer',
        };
        $admins = array_filter($this->adminCache, fn ($a) => $a['role'] === $role);

        return ($admins ?: $this->adminCache)[array_rand($admins ?: $this->adminCache)];
    }

    private function getRandomRegencyAdmin(): array
    {
        $admins = array_filter($this->adminCache, fn ($a) => $a['role'] === 'regency_admin');

        return ($admins ?: $this->adminCache)[array_rand($admins ?: $this->adminCache)];
    }

    private function getRandomVillageOfficer(): array
    {
        $admins = array_filter($this->adminCache, fn ($a) => $a['role'] === 'village_officer');

        return ($admins ?: $this->adminCache)[array_rand($admins ?: $this->adminCache)];
    }

    private function findProgram(string $programId): array
    {
        foreach ($this->programCache as $p) {
            if ($p['id'] === $programId) {
                return $p;
            }
        }

        return $this->programCache[0];
    }
}
