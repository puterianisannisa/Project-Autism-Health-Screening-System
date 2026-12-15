<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('screening_sessions', function (Blueprint $table) {
            $table->id('screening_id');
            $table->date('screening_date');
            $table->string('completion_status');
            $table->unsignedTinyInteger('total_score')->default(0);// Total score for the screening session calculated automatically based on the responses
            $table->string('risk_level')->nullable();// Risk level for the screening session calculated automatically based on the total score
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('screening_sessions');
    }
};
