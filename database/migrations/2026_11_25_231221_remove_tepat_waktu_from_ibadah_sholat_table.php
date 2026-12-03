<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ibadah_sholat', function (Blueprint $table) {
            $table->dropColumn('tepat_waktu');
        });
    }

    public function down(): void
    {
        Schema::table('ibadah_sholat', function (Blueprint $table) {
            $table->boolean('tepat_waktu')->nullable();
        });
    }
};
