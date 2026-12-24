<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notifikasi', function (Blueprint $table) {
            if (Schema::hasColumn('notifikasi', 'dalil_id')) {
                $table->dropConstrainedForeignId('dalil_id');
            }
        });

        Schema::dropIfExists('dalil');

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'notif_dalil_aktif')) {
                $table->dropColumn('notif_dalil_aktif');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'notif_dalil_aktif')) {
                $table->boolean('notif_dalil_aktif')->default(true);
            }
        });

        Schema::create('dalil', function (Blueprint $table) {
            $table->id();
            $table->text('isi_dalil');
            $table->text('terjemahan')->nullable();
            $table->string('sumber')->nullable();
            $table->string('kategori')->nullable();
            $table->timestamps();
        });

        Schema::table('notifikasi', function (Blueprint $table) {
            if (!Schema::hasColumn('notifikasi', 'dalil_id')) {
                $table->foreignId('dalil_id')->nullable()->constrained('dalil')->nullOnDelete();
            }
        });
    }
};
