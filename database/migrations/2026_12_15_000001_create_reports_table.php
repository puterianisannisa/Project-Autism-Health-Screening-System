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
            $table->unsignedBigInteger('child_id')->index();

            // BPPOKU child header snapshot for self-contained clinical readability
            $table->string('child_name');
            $table->string('child_mykid', 20)->nullable();
            $table->unsignedSmallInteger('child_age_months')->nullable();

            // Report metadata & selectable source records
            $table->string('title');
            $table->date('report_date');
            $table->json('selected_screening_ids')->nullable();
            $table->json('selected_routine_ids')->nullable();
            $table->json('screening_snapshots')->nullable();
            $table->json('routine_snapshots')->nullable();

            // Persisted risk tier & next-step pathway routing (SDD UC08 + Notes 1-2)
            $table->unsignedTinyInteger('risk_score')->nullable();
            $table->string('risk_level', 20)->index(); // Low, Moderate, High
            $table->string('confidence_level', 20)->default('High'); // High, Moderate, Low
            $table->string('next_step_action');

            // Parent & reviewer commentary
            $table->text('child_situation_notes');
            $table->text('reviewer_notes')->nullable();
            $table->string('status', 30)->default('Finalized'); // Draft, Finalized, Shared with Professional

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
