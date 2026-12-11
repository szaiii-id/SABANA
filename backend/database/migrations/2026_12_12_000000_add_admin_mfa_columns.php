<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admins', function (Blueprint $table): void {
            // Encrypted at rest (model cast); presence without
            // totp_confirmed_at means enrollment is pending, not active.
            $table->text('totp_secret')->nullable();
            $table->timestamp('totp_confirmed_at')->nullable();
            // Bcrypt hashes of one-time recovery codes; plaintext is shown once.
            $table->jsonb('mfa_recovery_codes')->nullable();
            // Highest TOTP timestep already consumed — replay guard.
            $table->unsignedBigInteger('totp_last_counter')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('admins', function (Blueprint $table): void {
            $table->dropColumn(['totp_secret', 'totp_confirmed_at', 'mfa_recovery_codes', 'totp_last_counter']);
        });
    }
};
