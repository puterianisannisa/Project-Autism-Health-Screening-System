<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_screenings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained('report_children')->cascadeOnDelete();
            $table->date('screening_date');
            $table->unsignedTinyInteger('score')->default(0);
            $table->string('risk_level', 20);
            $table->string('confidence_level', 20)->default('High');
            $table->string('completion_status', 40)->default('Completed (20/20)');
            $table->text('summary');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_screenings');
    }
};
