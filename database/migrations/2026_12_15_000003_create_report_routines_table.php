<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_routines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained('report_children')->cascadeOnDelete();
            $table->string('title');
            $table->string('category', 40);
            $table->string('scheduled_time', 10);
            $table->date('log_date');
            $table->string('status', 20)->default('Pending');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_routines');
    }
};
