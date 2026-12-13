<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\AssistanceEvidence;
use App\Models\AssistanceProgram;
use App\Models\AssistanceSubmission;
use App\Models\Citizen;
use App\Models\Disbursement;
use App\Models\EvaluationLog;
use App\Services\Admin\SubmissionIndexer;
use Elastic\Elasticsearch\Client;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Deterministic accounts and data for the Playwright E2E suite.
 *
 * Run explicitly: php artisan db:seed --class=E2eSeeder
 * Never registered in DatabaseSeeder, and refuses to run in production.
 */
final class E2eSeeder extends Seeder
{
    public const ADMIN_NIP = '198001012026000001';

    public const ADMIN_PASSWORD = 'E2EPass123!';

    /** Dev-only TOTP seed (base32 of the RFC 4226 test secret); helpers.ts mirrors it. */
    public const ADMIN_TOTP_SECRET = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

    public const REGIONAL_ADMIN_NIP = '198001012026000099';

    public const REGIONAL_ADMIN_PASSWORD = 'E2ERegional123!';

    /** Tanah Laut — the regency every default seeded submission belongs to. */
    public const REGIONAL_ADMIN_REGENCY = '6301';

    /**
     * WhatsApp number for seeded E2E citizens. Defaults to the project
     * owner's number (082158935167) so no OTP can ever be delivered to a
     * stranger; override locally with E2E_CITIZEN_WA_NUMBER. Combined with
     * the FonnteService non-production guard and a paused queue during
     * E2E runs, this keeps test traffic off real inboxes entirely.
     */
    public static function citizenWaNumber(): string
    {
        return (string) env('E2E_CITIZEN_WA_NUMBER', '6282158935167');
    }

    public const CITIZEN_NIK = '6301010101010001';

    public const CITIZEN_PIN = '123456';

    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->warn('E2eSeeder tidak dijalankan di production.');

            return;
        }

        $admin = Admin::updateOrCreate(
            ['nip' => self::ADMIN_NIP],
            [
                'name' => 'E2E Super Admin',
                'password' => self::ADMIN_PASSWORD,
                'role' => 'super_admin',
                'is_active' => true,
            ],
        );

        // E2E admin is MFA-enrolled with the deterministic dev secret so the
        // Playwright helper can complete the login challenge.
        $admin->forceFill([
            'totp_secret' => env('E2E_ADMIN_TOTP_SECRET', self::ADMIN_TOTP_SECRET),
            'totp_confirmed_at' => now(),
            'mfa_recovery_codes' => [],
            'totp_last_counter' => null,
        ])->save();

        // Regional (regency) admin scoped to Tanah Laut, for region-scope E2E.
        $regionalAdmin = Admin::updateOrCreate(
            ['nip' => self::REGIONAL_ADMIN_NIP],
            [
                'name' => 'E2E Admin Tanah Laut',
                'password' => self::REGIONAL_ADMIN_PASSWORD,
                'role' => 'regency_admin',
                'regency_id' => self::REGIONAL_ADMIN_REGENCY,
                'district_id' => null,
                'village_id' => null,
                'is_active' => true,
            ],
        );
        $regionalAdmin->forceFill([
            'totp_secret' => env('E2E_ADMIN_TOTP_SECRET', self::ADMIN_TOTP_SECRET),
            'totp_confirmed_at' => now(),
            'mfa_recovery_codes' => [],
            'totp_last_counter' => null,
        ])->save();

        $citizens = [];

        foreach (range(1, 8) as $index) {
            $nik = sprintf('630101010101%04d', $index);

            $citizen = Citizen::updateOrCreate(
                ['nik' => $nik],
                [
                    'family_card_number' => sprintf('630101010101%04d', 1000 + $index),
                    'full_name' => 'E2E Warga '.$index,
                    'whatsapp_number' => self::citizenWaNumber(),
                    'pin' => Hash::make(self::CITIZEN_PIN),
                    'is_verified' => true,
                    'temporary_pin' => null,
                    'temporary_pin_expired_at' => null,
                ],
            );

            RateLimiter::clear('submit-assistance:'.$citizen->id);
            RateLimiter::clear('login:'.$citizen->nik);
            RateLimiter::clear('update-assistance:'.$citizen->id);

            // Named-limiter keys are hashed (md5(name.sha1(key))), so
            // per-key clears cannot reach the 'submissions' limiter.
            // Flushing the cache resets every limiter for the next project
            // run (shared Redis in CI; see ci.yml E2E job).
            Cache::flush();

            $citizens[$index] = $citizen;
        }

        // Each E2E run starts from a clean slate for the deterministic citizens.
        $citizenIds = array_map(static fn (Citizen $citizen): string => $citizen->id, $citizens);

        EvaluationLog::query()->whereIn('citizen_id', $citizenIds)->delete();
        Disbursement::query()->whereIn('citizen_id', $citizenIds)->delete();
        AssistanceSubmission::query()->whereIn('citizen_id', $citizenIds)->get()
            ->each(fn (AssistanceSubmission $submission) => $submission->forceDelete());

        $programA = $this->program('e2e-program-bantuan', 'Program Bantuan E2E');
        $programB = $this->program('e2e-program-validasi', 'Program Validasi E2E');

        // Citizen 1 stays clean for the submission journey.
        // Citizen 2: pending submission for verification approval.
        $pending = $this->submission($citizens[2], $programA, 'pending', 'SBN-E2E-PEND');

        // Citizen 3: validated submission for disbursement.
        $validated = $this->submission($citizens[3], $programA, 'validated', 'SBN-E2E-VALD');

        // Citizen 4: completed submission with disbursement and evaluation ready.
        $completed = $this->submission($citizens[4], $programA, 'completed', 'SBN-E2E-C04');
        Disbursement::create([
            'submission_id' => $completed->id,
            'program_id' => $programA->id,
            'citizen_id' => $citizens[4]->id,
            'amount' => 500000,
            'disbursed_at' => now()->toDateString(),
            'method' => 'village_cash',
            'reference_number' => 'E2E-DSB-'.str_pad('4', 8, '0', STR_PAD_LEFT),
            'disbursed_by' => $admin->id,
        ]);
        EvaluationLog::create([
            'submission_id' => $completed->id,
            'program_id' => $programA->id,
            'citizen_id' => $citizens[4]->id,
            'village_id' => '6301010001',
            'district_id' => '6301010',
            'regency_id' => '6301',
            'status' => 'updated',
            'triggered_by' => 'system',
            'triggered_at' => now(),
        ]);

        // Citizen 5: needs-revision submission for the citizen revision flow.
        $this->submission($citizens[5], $programB, 'needs_revision', 'SBN-E2E-REV');

        // Citizens 7 and 8: pending submissions for admin verification actions.
        $pendingReject = $this->submission($citizens[7], $programB, 'pending', 'SBN-E2E-REJ');
        $pendingRevision = $this->submission($citizens[8], $programB, 'pending', 'SBN-E2E-RVS');

        // Citizen 9: unverified, holding a known OTP for the verify flow.
        Citizen::updateOrCreate(
            ['nik' => '6301010101010009'],
            [
                'family_card_number' => '6301010101011009',
                'full_name' => 'E2E Warga OTP',
                'whatsapp_number' => self::citizenWaNumber(),
                'pin' => Hash::make(self::CITIZEN_PIN),
                'is_verified' => false,
                'temporary_pin' => Hash::make('123456'),
                // 60 minutes, not 10: the slowest E2E project (webkit) takes
                // ~19 minutes end-to-end, so a 10-minute OTP expires before
                // citizen-otp.spec runs. Matches Citizen 11 below.
                'temporary_pin_expired_at' => now()->addMinutes(60),
            ],
        );

        // Citizen 10: clean completed history with a disbursement receipt.
        $citizen10 = Citizen::updateOrCreate(
            ['nik' => '6301010101010010'],
            [
                'family_card_number' => '6301010101011010',
                'full_name' => 'E2E Warga Selesai',
                'whatsapp_number' => self::citizenWaNumber(),
                'pin' => Hash::make(self::CITIZEN_PIN),
                'is_verified' => true,
                'temporary_pin' => null,
                'temporary_pin_expired_at' => null,
            ],
        );
        $completedHistory = $this->submission($citizen10, $programA, 'completed', 'SBN-E2E-CMPL');
        Disbursement::updateOrCreate(
            ['submission_id' => $completedHistory->id],
            [
                'program_id' => $programA->id,
                'citizen_id' => $citizen10->id,
                'amount' => 500000,
                'disbursed_at' => now()->toDateString(),
                'method' => 'village_cash',
                'reference_number' => 'E2E-DSB-'.str_pad('10', 8, '0', STR_PAD_LEFT),
                'disbursed_by' => $admin->id,
            ],
        );

        // Citizen 11: verified, holding a known reset-PIN OTP (123456) for
        // the full forgot/reset PIN browser flow. Reseeding restores it.
        Citizen::updateOrCreate(
            ['nik' => '6301010101010011'],
            [
                'family_card_number' => '6301010101011011',
                'full_name' => 'E2E Warga Reset',
                'whatsapp_number' => self::citizenWaNumber(),
                'pin' => Hash::make(self::CITIZEN_PIN),
                'is_verified' => true,
                'temporary_pin' => Hash::make('123456'),
                'temporary_pin_expired_at' => now()->addMinutes(60),
            ],
        );

        // Citizen 12: submission in Kotabaru (6302) — outside the regional
        // admin's Tanah Laut scope, used by the region-scope E2E spec.
        $citizen12 = Citizen::updateOrCreate(
            ['nik' => '6301010101010012'],
            [
                'family_card_number' => '6301010101011012',
                'full_name' => 'E2E Warga Kotabaru',
                'whatsapp_number' => self::citizenWaNumber(),
                'pin' => Hash::make(self::CITIZEN_PIN),
                'is_verified' => true,
                'temporary_pin' => null,
                'temporary_pin_expired_at' => null,
            ],
        );
        $this->submission(
            $citizen12, $programA, 'pending', 'SBN-E2E-KOTABARU',
            '6302', '6302010', '6302010001',
        );

        // Citizen 4 also has an evaluation whose new submission is pending,
        // so the admin "Hentikan" (revoke) action is available.
        $evaluationSubmission = $this->submission($citizens[4], $programA, 'pending', 'SBN-E2E-EVAL');
        EvaluationLog::query()
            ->where('submission_id', $completed->id)
            ->update(['new_submission_id' => $evaluationSubmission->id]);

        // Verification requires zooming each required document, so every
        // pending submission needs an evidence record to click.
        foreach ([$pending, $pendingReject, $pendingRevision] as $submission) {
            AssistanceEvidence::query()->create([
                'submission_id' => $submission->id,
                'image_type' => 'ktp',
                'image_url' => 'https://res.cloudinary.com/demo/image/upload/sample.jpg',
                'cloud_public_id' => 'e2e/'.$submission->registration_number,
            ]);
        }

        $this->indexSubmissionsForSearch();

        $this->command?->info('Seeded E2E admin, citizens, programs and submissions.');
    }

    private function indexSubmissionsForSearch(): void
    {
        try {
            $client = app(Client::class);

            // The shared ES instance accumulates stale documents from test/dev
            // runs; reset it so the verification queue is deterministic.
            $client->deleteByQuery([
                'index' => 'sabana_submissions',
                'body' => ['query' => ['match_all' => new \stdClass]],
            ]);

            $indexer = app(SubmissionIndexer::class);
            AssistanceSubmission::query()
                ->with(['citizen', 'program'])
                ->where('registration_number', 'like', 'SBN-E2E-%')
                ->each(fn (AssistanceSubmission $submission) => $indexer->index($submission));

            $client->indices()->refresh(['index' => 'sabana_submissions']);

            Cache::tags(['verification-list', 'programs', 'citizen'])->flush();
        } catch (\Throwable $e) {
            $this->command?->warn('E2E search reindex skipped: '.$e->getMessage());
        }
    }

    private function program(string $slug, string $name): AssistanceProgram
    {
        return AssistanceProgram::updateOrCreate(
            ['slug' => $slug],
            [
                'name' => $name,
                'description' => 'Program deterministik untuk pengujian E2E.',
                'status' => 'active',
                'start_date' => now()->subDay(),
                'end_date' => now()->addDays(365),
                'quota_total' => 100,
                'benefit_amount' => 500000,
                'criteria' => [
                    'inputs' => [
                        [
                            'key' => 'usia',
                            'label' => 'Usia',
                            'type' => 'number',
                            'sifat' => 'benefit',
                            'weight' => 100,
                            'ideal_value' => 60,
                        ],
                    ],
                    'documents' => [
                        ['key' => 'ktp', 'label' => 'KTP', 'required' => true],
                    ],
                ],
            ],
        );
    }

    private function submission(
        Citizen $citizen,
        AssistanceProgram $program,
        string $status,
        string $registrationNumber,
        string $regencyId = '6301',
        string $districtId = '6301010',
        string $villageId = '6301010001',
    ): AssistanceSubmission {
        return AssistanceSubmission::updateOrCreate(
            ['registration_number' => $registrationNumber],
            [
                'citizen_id' => $citizen->id,
                'program_id' => $program->id,
                'regency_id' => $regencyId,
                'district_id' => $districtId,
                'village_id' => $villageId,
                'status' => $status,
                'submission_data' => ['usia' => 35],
                'disbursement_method' => 'village_cash',
                'last_submission_date' => now(),
            ],
        );
    }
}
