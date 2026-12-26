<?php

use Database\Seeders\MChatRQuestionSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('screening_sessions', function (Blueprint $t): void {
            $t->foreignId('child_id')->nullable()->constrained()->cascadeOnDelete();
            $t->timestamp('archived_at')->nullable();
        });
        Schema::table('daily_routines', function (Blueprint $t): void {
            $t->foreign('child_id')->references('id')->on('children')->cascadeOnDelete();
        });
        Schema::table('navigator_cases', function (Blueprint $t): void {
            $t->foreignId('screening_id')->nullable()->unique()->constrained('screening_sessions', 'screening_id')->cascadeOnDelete();
            $t->foreignId('child_id')->nullable()->constrained()->cascadeOnDelete();
        });
        Schema::create('family_reports', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('child_id')->constrained()->cascadeOnDelete();
            $t->foreignId('screening_id')->unique()->constrained('screening_sessions', 'screening_id')->cascadeOnDelete();
            $t->text('notes')->nullable();
            $t->timestamps();
        });
        Schema::create('report_files', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('family_report_id')->constrained()->cascadeOnDelete();
            $t->string('path');
            $t->timestamps();
        });
        Schema::create('routine_logs', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('child_id')->constrained()->cascadeOnDelete();
            $t->foreignId('daily_routine_id')->nullable()->constrained()->nullOnDelete();
            $t->string('title');
            $t->date('routine_date');
            $t->timestamp('completed_at')->nullable();
            $t->unique(['daily_routine_id', 'routine_date']);
        });
        Schema::create('family_reads', function (Blueprint $t): void {
            $t->foreignId('child_id')->constrained()->cascadeOnDelete();
            $t->string('event');
            $t->unique(['child_id', 'event']);
        });
        (new MChatRQuestionSeeder)->run();
    }

    public function down(): void
    {
        foreach (['family_reads', 'routine_logs', 'report_files', 'family_reports'] as $name) {
            Schema::dropIfExists($name);
        }
        Schema::table('navigator_cases', function (Blueprint $t): void {
            $t->dropConstrainedForeignId('child_id');
            $t->dropUnique(['screening_id']);
            $t->dropConstrainedForeignId('screening_id');
        });
        Schema::table('daily_routines', function (Blueprint $t): void {
            $t->dropForeign(['child_id']);
        });
        Schema::table('screening_sessions', function (Blueprint $t): void {
            $t->dropConstrainedForeignId('child_id');
            $t->dropColumn('archived_at');
        });
    }
};
