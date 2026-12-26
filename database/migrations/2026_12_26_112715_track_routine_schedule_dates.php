<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('daily_routines', function (Blueprint $table): void {
            $table->unsignedSmallInteger('duration_minutes')->default(15);
            $table->date('schedule_from')->nullable();
        });
        DB::table('daily_routines')->update(['schedule_from' => today()->toDateString()]);
    }

    public function down(): void
    {
        Schema::table('daily_routines', function (Blueprint $table): void {
            $table->dropColumn(['duration_minutes', 'schedule_from']);
        });
    }
};
