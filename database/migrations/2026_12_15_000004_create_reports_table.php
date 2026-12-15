<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('child_id')->constrained('report_children')->cascadeOnDelete();
            $table->string('title');
            $table->date('report_date');
            $table->unsignedTinyInteger('risk_score')->nullable();
            $table->string('risk_level', 20)->index();
            $table->string('confidence_level', 20)->default('High');
            $table->string('next_step_action');
            $table->text('child_situation_notes');
            $table->text('reviewer_notes')->nullable();
            $table->string('status', 30)->default('Finalized');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
