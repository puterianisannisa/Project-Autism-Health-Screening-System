<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('navigator_cases', function (Blueprint $t) {
            $t->id();
            $t->uuid('owner');
            $t->string('scenario');
            $t->unique(['owner', 'scenario']);
            $t->date('started')->nullable();
            $t->string('reminder')->nullable()->default('20:00');
            $t->json('saved')->nullable();
            $t->json('seen')->nullable();
            $t->json('requests')->nullable();
            $t->timestamps();
        });
        Schema::create('navigator_entries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('navigator_case_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('day');
            $t->unique(['navigator_case_id', 'day']);
            $t->json('answers');
            $t->text('note')->nullable();
            $t->boolean('concern');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('navigator_entries');
        Schema::dropIfExists('navigator_cases');
    }
};
