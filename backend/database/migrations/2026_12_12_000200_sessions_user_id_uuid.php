<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * UUID support for the database session store.
 *
 * The original sessions table used foreignId('user_id') (bigint), but this
 * application's citizens and admins use UUID primary keys. Writing the
 * authenticated UUID into a bigint column makes Postgres reject the session
 * write (SQLSTATE 22P02) and turns every cookie-session login into a 500.
 */
return new class extends Migration
{
    public function up(): void
    {
        $connection = DB::connection();

        if ($connection->getDriverName() === 'pgsql') {
            $type = $connection->selectOne(
                "select data_type from information_schema.columns where table_name = 'sessions' and column_name = 'user_id'"
            )?->data_type;

            if (in_array($type, ['bigint', 'integer', 'smallint'], true)) {
                // Session rows are disposable: clearing avoids casting old
                // numeric ids (not valid UUIDs) and signs users out once.
                DB::table('sessions')->delete();
                $connection->statement(
                    'ALTER TABLE sessions ALTER COLUMN user_id TYPE varchar(36) USING NULL'
                );
            }

            return;
        }

        if (in_array(Schema::getColumnType('sessions', 'user_id'), ['bigint', 'integer'], true)) {
            DB::table('sessions')->delete();
            Schema::table('sessions', function (Blueprint $table): void {
                $table->string('user_id', 36)->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        // The UUID shape is the correct one; no destructive rollback.
    }
};
