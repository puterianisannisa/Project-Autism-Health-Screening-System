<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tables = ['report_notifications', 'report_routine', 'report_screening', 'reports', 'report_routines', 'report_screenings', 'report_children'];
        foreach ($tables as $table) {
            if (Schema::hasTable($table) && DB::table($table)->exists() && getenv('AESSS_ARCHIVE_VERIFIED') !== 'yes') {
                throw new RuntimeException('Back up and verify the standalone reporting data before retiring it.');
            }
        }
        foreach ($tables as $table) {
            Schema::dropIfExists($table);
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Restore the pre-integration backup to recover standalone reporting records.');
    }
};
