<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const FRAMEWORK_MIGRATIONS = [
        '0001_01_01_000000_create_users_table.php',
        '0001_01_01_000001_create_cache_table.php',
        '0001_01_01_000002_create_jobs_table.php',
        '2026_11_26_084341_create_personal_access_tokens_table.php',
    ];

    public function up(): void
    {
        Schema::withoutForeignKeyConstraints(function (): void {
            DB::transaction(function (): void {
                foreach (['users', 'personal_access_tokens', 'jobs', 'job_batches', 'failed_jobs'] as $table) {
                    if (DB::table($table)->exists()) {
                        throw new RuntimeException("Archive the records in {$table} before removing this table.");
                    }
                }

                Schema::table('tours', function (Blueprint $table): void {
                    $table->unsignedInteger('free_places')->default(0)->change();
                });

                foreach (array_reverse(self::FRAMEWORK_MIGRATIONS) as $file) {
                    (require __DIR__.'/'.$file)->down();
                }
            });
        });
    }

    public function down(): void
    {
        Schema::withoutForeignKeyConstraints(function (): void {
            DB::transaction(function (): void {
                foreach (self::FRAMEWORK_MIGRATIONS as $file) {
                    (require __DIR__.'/'.$file)->up();
                }

                Schema::table('tours', function (Blueprint $table): void {
                    $table->unsignedInteger('free_places')->default(10)->change();
                });
            });
        });
    }
};
