<?php

declare(strict_types=1);

namespace Tests\Feature\Integration\Verification;

use App\Exceptions\DomainException;
use App\Models\Admin;
use App\Models\AssistanceProgram;
use App\Models\AssistanceSubmission;
use App\Models\Citizen;
use App\Services\Admin\VerificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * True two-process concurrency check for the quota race: worker B blocks
 * on the program row lock held by worker A; once released it proceeds,
 * and only one of the two approvals can consume the single quota slot.
 */
final class QuotaConcurrencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_parallel_approvals_cannot_exceed_quota(): void
    {
        if (! function_exists('pcntl_fork')) {
            $this->markTestSkipped('pcntl extension is required for the concurrency test.');
        }

        config()->set('database.connections.pgsql_lock', array_merge(
            config('database.connections.pgsql'),
            ['name' => 'pgsql_lock']
        ));

        // All fixtures are committed through the second connection so a
        // separate process can see them (the test transaction cannot).
        $program = $this->makeCommitted(new AssistanceProgram, [
            'name' => 'Concurrency Program '.uniqid(),
            'slug' => 'concurrency-'.Str::lower(Str::random(12)),
            'description' => 'Deskripsi',
            'status' => 'active',
            'start_date' => now()->subDay(),
            'end_date' => now()->addDays(30),
            'quota_total' => 1,
            'benefit_amount' => 500000,
        ]);

        $admin = $this->makeCommitted(new Admin, [
            'nip' => '199001012020011099',
            'name' => 'Concurrency Admin',
            'password' => bcrypt('password'),
            'role' => 'super_admin',
            'is_active' => true,
        ]);

        $citizen = $this->makeCommitted(new Citizen, [
            'nik' => '6301010101010888',
            'family_card_number' => '6301010101010887',
            'full_name' => 'Concurrency Citizen',
            'whatsapp_number' => '081288888888',
            'pin' => bcrypt('123456'),
            'is_verified' => true,
        ]);

        $makeSubmission = fn (string $number): AssistanceSubmission => $this->makeCommitted(new AssistanceSubmission, [
            'citizen_id' => $citizen->id,
            'program_id' => $program->id,
            'registration_number' => $number,
            'regency_id' => '6301',
            'district_id' => '6301010',
            'village_id' => '6301010001',
            'status' => 'pending',
            'submission_data' => [],
            'disbursement_method' => 'village_cash',
        ]);

        $first = $makeSubmission('SBN-CONCUR1');

        $lockConnection = DB::connection('pgsql_lock');
        $lockConnection->beginTransaction();
        $lockConnection->table('assistance_programs')
            ->where('id', $program->id)
            ->lockForUpdate()
            ->first();

        $resultFile = tempnam(sys_get_temp_dir(), 'quota-race-');
        $startedAt = microtime(true);

        $pid = pcntl_fork();
        $this->assertGreaterThanOrEqual(0, $pid);

        if ($pid === 0) {
            // Child worker: use a brand-new connection. Never disconnect the
            // inherited PDOs — libpq would send Terminate and kill the
            // parent's session. The inherited sockets stay open via the
            // parent's copies when this process dies.
            config()->set('database.connections.pgsql_child', array_merge(
                config('database.connections.pgsql'),
                ['name' => 'pgsql_child']
            ));
            DB::setDefaultConnection('pgsql_child');

            try {
                $childAdmin = Admin::query()->findOrFail($admin->id);
                app(VerificationService::class)->approve($first->id, $childAdmin);
                file_put_contents($resultFile, 'approved');
            } catch (\Throwable $e) {
                file_put_contents($resultFile, get_class($e).': '.$e->getMessage());
            }

            posix_kill(posix_getpid(), 9);
        }

        // Hold the lock long enough that the child is demonstrably blocked.
        sleep(2);
        $lockConnection->rollBack();

        pcntl_waitpid($pid, $status);
        $childOutcome = trim((string) file_get_contents($resultFile));
        @unlink($resultFile);

        $this->assertSame(
            'approved',
            $childOutcome,
            'Child worker should have been serialized by the lock and then approved. Elapsed: '
                .round(microtime(true) - $startedAt, 2).'s'
        );
        $this->assertSame('validated', $first->fresh()->status);

        // The single quota slot is now consumed by the child worker; a
        // second submission (created after the race) cannot be approved.
        $second = $makeSubmission('SBN-CONCUR2');

        try {
            app(VerificationService::class)->approve($second->id, $admin);
            $this->fail('Second approval should have exceeded the quota.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('Kuota program', $e->getMessage());
        }

        $validatedCount = AssistanceSubmission::query()
            ->where('program_id', $program->id)
            ->where('status', 'validated')
            ->count();

        $this->assertSame(1, $validatedCount);

        // Fixtures were committed through the second connection, outside the
        // test transaction — remove them so later tests see a clean database.
        $lockConnection->table('assistance_submissions')->whereIn('id', [$first->id, $second->id])->delete();
        $lockConnection->table('citizens')->where('id', $citizen->id)->delete();
        $lockConnection->table('admins')->where('id', $admin->id)->delete();
        $lockConnection->table('assistance_programs')->where('id', $program->id)->delete();
    }

    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  TModel  $model
     * @param  array<string, mixed>  $attributes
     * @return TModel
     */
    private function makeCommitted($model, array $attributes)
    {
        $model->setConnection('pgsql_lock');
        $model->forceFill($attributes)->save();

        return $model;
    }
}
