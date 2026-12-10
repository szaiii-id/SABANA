<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('citizens', function (Blueprint $table): void {
            $table->index('whatsapp_number', 'idx_citizens_whatsapp');
        });

        Schema::table('assistance_submissions', function (Blueprint $table): void {
            $table->index(
                ['program_id', 'smart_score', 'created_at'],
                'idx_submissions_program_smart_created'
            );
        });

        Schema::table('evaluation_logs', function (Blueprint $table): void {
            $table->index('regency_id', 'idx_evaluations_regency');
            $table->index('district_id', 'idx_evaluations_district');
        });
    }

    public function down(): void
    {
        Schema::table('evaluation_logs', function (Blueprint $table): void {
            $table->dropIndex('idx_evaluations_district');
            $table->dropIndex('idx_evaluations_regency');
        });

        Schema::table('assistance_submissions', function (Blueprint $table): void {
            $table->dropIndex('idx_submissions_program_smart_created');
        });

        Schema::table('citizens', function (Blueprint $table): void {
            $table->dropIndex('idx_citizens_whatsapp');
        });
    }
};
