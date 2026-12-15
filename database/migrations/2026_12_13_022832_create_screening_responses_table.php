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
        Schema::create('screening_responses', function (Blueprint $table) {
            $table->id('response_id');
            $table->foreignId('screening_id')->constrained('screening_sessions', 'screening_id')->onDelete('cascade');
            $table->unsignedTinyInteger('q_no');
            $table->foreign('q_no')->references('q_no')->on('m_chat_r_questions')->onDelete('cascade');
            $table->boolean('answer');
            $table->timestamps();

            $table->unique(['screening_id', 'q_no'],'session_qno_unique'); // Ensure unique responses for each question in a screening session
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('screening_responses');
    }
};
