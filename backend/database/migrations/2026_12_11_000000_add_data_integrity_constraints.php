<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Guard the one-disbursement-per-submission invariant in the database
        // itself (the service also checks under lock).
        Schema::table('disbursements', function (Blueprint $table): void {
            $table->unique('submission_id', 'uniq_disbursements_submission');
        });

        DB::statement(
            "ALTER TABLE assistance_submissions ADD CONSTRAINT chk_submissions_status CHECK (status IN ('pending','validated','rejected','completed','needs_revision','evaluation_pending','revoked'))"
        );

        DB::statement(
            "ALTER TABLE evaluation_logs ADD CONSTRAINT chk_evaluations_status CHECK (status IN ('triggered','updated','approved','revoked'))"
        );

        // Nullify orphan regions before adding foreign keys so legacy rows
        // without matching region records do not block the migration.
        DB::statement(
            'UPDATE evaluation_logs e SET regency_id = NULL WHERE regency_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM regencies r WHERE r.id = e.regency_id)'
        );
        DB::statement(
            'UPDATE evaluation_logs e SET district_id = NULL WHERE district_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM districts d WHERE d.id = e.district_id)'
        );
        DB::statement(
            'UPDATE evaluation_logs e SET village_id = NULL WHERE village_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM villages v WHERE v.id = e.village_id)'
        );

        Schema::table('evaluation_logs', function (Blueprint $table): void {
            $table->foreign('regency_id', 'fk_evaluations_regency')
                ->references('id')->on('regencies')
                ->nullOnDelete();
            $table->foreign('district_id', 'fk_evaluations_district')
                ->references('id')->on('districts')
                ->nullOnDelete();
            $table->foreign('village_id', 'fk_evaluations_village')
                ->references('id')->on('villages')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('evaluation_logs', function (Blueprint $table): void {
            $table->dropForeign('fk_evaluations_village');
            $table->dropForeign('fk_evaluations_district');
            $table->dropForeign('fk_evaluations_regency');
        });

        DB::statement('ALTER TABLE evaluation_logs DROP CONSTRAINT chk_evaluations_status');
        DB::statement('ALTER TABLE assistance_submissions DROP CONSTRAINT chk_submissions_status');

        Schema::table('disbursements', function (Blueprint $table): void {
            $table->dropUnique('uniq_disbursements_submission');
        });
    }
};
