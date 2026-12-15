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
        Schema::create('m_chat_r_questions', function (Blueprint $table) {
            $table->unsignedTinyInteger('q_no')->primary();// Primary key ikut qNo 1-20
            $table->text('q_text');
            $table->string('scoring_rule');
            $table->string('domain_category')->nulltable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('m_chat_r_questions');
    }
};
