<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_routines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('child_id')->nullable()->index();

            // Routine configuration & checklist fields
            $table->string('title');
            $table->string('category')->nullable();
            $table->time('scheduled_time');
            $table->string('repeat_type')->default('daily'); // daily, weekdays, custom
            $table->json('repeat_days')->nullable(); // e.g., ["mon","wed","fri"]
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_completed')->default(false);
            $table->timestamp('completed_at')->nullable();

            // Before-due & overdue reminder tracking
            $table->boolean('notify_before_enabled')->default(true);
            $table->unsignedSmallInteger('notify_before_minutes')->default(15);
            $table->timestamp('before_notified_at')->nullable();

            $table->boolean('notify_overdue_enabled')->default(true);
            $table->unsignedSmallInteger('overdue_after_minutes')->default(0);
            $table->timestamp('overdue_notified_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_routines');
    }
};