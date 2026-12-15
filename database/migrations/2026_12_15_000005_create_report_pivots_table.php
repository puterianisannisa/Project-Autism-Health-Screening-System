<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_screening', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_id')->constrained('reports')->cascadeOnDelete();
            $table->foreignId('report_screening_id')->constrained('report_screenings')->cascadeOnDelete();
            $table->unique(['report_id', 'report_screening_id']);
        });

        Schema::create('report_routine', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_id')->constrained('reports')->cascadeOnDelete();
            $table->foreignId('report_routine_id')->constrained('report_routines')->cascadeOnDelete();
            $table->unique(['report_id', 'report_routine_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_routine');
        Schema::dropIfExists('report_screening');
    }
};
