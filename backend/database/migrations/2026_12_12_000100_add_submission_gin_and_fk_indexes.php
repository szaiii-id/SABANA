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
        // JSONB containment/key-existence lookups over dynamic criteria
        // (idempotency key, anomaly markers) at growing volume.
        DB::statement('CREATE INDEX idx_submissions_data_gin ON assistance_submissions USING gin (submission_data)');

        // PostgreSQL does not index foreign keys automatically; these FK
        // columns were previously reachable only by sequential scan.
        Schema::table('assistance_evidences', function (Blueprint $table): void {
            $table->index('submission_id', 'idx_evidences_submission');
        });

        Schema::table('evaluation_logs', function (Blueprint $table): void {
            $table->index('program_id', 'idx_evaluations_program');
            $table->index('new_submission_id', 'idx_evaluations_new_submission');
            $table->index('decided_by', 'idx_evaluations_decided_by');
        });
    }

    public function down(): void
    {
        Schema::table('evaluation_logs', function (Blueprint $table): void {
            $table->dropIndex('idx_evaluations_decided_by');
            $table->dropIndex('idx_evaluations_new_submission');
            $table->dropIndex('idx_evaluations_program');
        });

        Schema::table('assistance_evidences', function (Blueprint $table): void {
            $table->dropIndex('idx_evidences_submission');
        });

        DB::statement('DROP INDEX IF EXISTS idx_submissions_data_gin');
    }
};
