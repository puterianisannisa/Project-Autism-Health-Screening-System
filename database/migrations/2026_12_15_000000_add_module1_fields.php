<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('role', 10)->default('parent');
            $t->string('contact_no', 20)->nullable();
            $t->string('relationship', 30)->nullable();
            $t->string('preferred_language', 20)->nullable();
            $t->string('staff_id', 50)->nullable();
            $t->string('department', 100)->nullable();
        });
        Schema::table('children', function (Blueprint $t) {
            $t->string('my_kid_no', 12)->nullable()->unique();
        });
        Schema::create('bppoku_documents', function (Blueprint $t) {
            $t->id();
            $t->foreignId('child_id')->unique()->constrained('children')->cascadeOnDelete();
            $t->string('form_version', 20)->default('Pindaan 2019');
            $t->string('jkm_reg_status', 30)->default('Draft');
            $t->date('submission_date')->nullable();
            $t->timestamps();
        });
        Schema::create('reminder_preferences', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('category', 50);
            $t->boolean('enabled')->default(true);
            $t->string('frequency', 20);
            $t->time('reminder_time');
            $t->string('sound_option', 50);
            $t->timestamps();
        });
        Schema::create('user_sessions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->timestamp('login_time');
            $t->string('ip_address', 45)->nullable();
            $t->boolean('is_active')->default(true);
        });
    }
};
