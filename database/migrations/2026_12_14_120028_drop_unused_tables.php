<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('ibadah_sholat', 'jadwal_id')) {
            Schema::table('ibadah_sholat', function (Blueprint $table) {
                $table->dropForeign(['jadwal_id']);
                $table->dropColumn('jadwal_id');
            });
        }

        Schema::dropIfExists('masjid_pengguna');
        Schema::dropIfExists('masjid');
        Schema::dropIfExists('statistik_ibadah');
        Schema::dropIfExists('jadwal_sholat');
    }

    public function down(): void
    {
        Schema::create('jadwal_sholat', function (Blueprint $table) {
            $table->id();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->string('lokasi')->nullable();
            $table->date('tanggal');
            $table->string('nama_sholat');
            $table->time('waktu_mulai');
            $table->time('waktu_selesai')->nullable();
            $table->timestamps();
            $table->unique(['latitude', 'longitude', 'tanggal', 'nama_sholat']);
        });

        Schema::table('ibadah_sholat', function (Blueprint $table) {
            $table->foreignId('jadwal_id')->nullable()->constrained('jadwal_sholat')->nullOnDelete();
        });

        Schema::create('statistik_ibadah', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('periode');
            $table->date('tanggal_mulai');
            $table->integer('total_sholat_wajib')->default(0);
            $table->integer('total_sholat_sunnah')->default(0);
            $table->decimal('persentase_tepat_waktu', 5, 2)->default(0);
            $table->integer('streak_terpanjang')->default(0);
            $table->integer('point')->default(0);
            $table->timestamps();
            $table->unique(['user_id', 'periode', 'tanggal_mulai']);
        });

        Schema::create('masjid', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('alamat')->nullable();
            $table->double('latitude');
            $table->double('longitude');
            $table->timestamps();
        });

        Schema::create('masjid_pengguna', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('masjid_id')->constrained('masjid')->cascadeOnDelete();
            $table->boolean('dikunjungi')->default(false);
            $table->boolean('favorit')->default(false);
            $table->primary(['user_id', 'masjid_id']);
        });
    }
};
