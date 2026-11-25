<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mode_libur_periods', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai')->nullable();

            $table->timestamps();

            $table->index(['user_id', 'tanggal_mulai']);
        });

        // Backfill periode Mode Libur yang masih aktif.
        // Data pengguna lama tetap dipertahankan.
        $usersAktifLibur = DB::table('users')
            ->where('mode_libur', true)
            ->whereNotNull('tgl_mulai_libur')
            ->orderBy('id')
            ->get();

        foreach ($usersAktifLibur as $user) {
            DB::table('mode_libur_periods')->insert([
                'user_id' => $user->id,
                'tanggal_mulai' => $user->tgl_mulai_libur,
                'tanggal_selesai' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mode_libur_periods');
    }
};
