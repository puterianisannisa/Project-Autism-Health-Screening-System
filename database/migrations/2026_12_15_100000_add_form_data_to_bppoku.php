<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bppoku_documents', fn (Blueprint $t) => $t->json('form_data')->nullable());
    }

    public function down(): void
    {
        Schema::table('bppoku_documents', fn (Blueprint $t) => $t->dropColumn('form_data'));
    }
};
