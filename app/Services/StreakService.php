<?php

namespace App\Services;

use App\Models\JenisIbadah;
use App\Models\Streak;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class StreakService
{
    /**
     * Menghitung ulang streak pribadi berdasarkan lima sholat wajib.
     * Hari dalam periode Mode Libur dilewati tanpa memutus streak.
     */
    public function sync(User $user): array
    {
        return DB::transaction(function () use ($user) {

            $today = Carbon::today();
            $todayString = $today->toDateString();

            // Ambil lima jenis sholat wajib dari data master.
            $jenisSholatWajib = JenisIbadah::query()
                ->whereNull('user_id')
                ->where('kategori', 'wajib')
                ->pluck('id');

            // Pastikan data master sesuai aturan lima sholat wajib.
            if ($jenisSholatWajib->count() !== 5) {
                throw new \RuntimeException(
                    'Data master harus memiliki tepat lima jenis sholat wajib.'
                );
            }

            // Ambil streak pribadi pengguna.
            $streak = $user->streaks()
                ->where('tipe', 'pribadi')
                ->first();

            // Ambil tanggal yang memenuhi lima sholat wajib.
            $completeDays = DB::table('ibadah_sholat')
                ->selectRaw(
                    'tanggal, COUNT(DISTINCT jenis_ibadah_id) as total'
                )
                ->where('user_id', $user->id)
                ->whereIn('jenis_ibadah_id', $jenisSholatWajib)
                ->where('status', 'selesai')
                ->whereDate('tanggal', '<=', $todayString)
                ->groupBy('tanggal')
                ->pluck('total', 'tanggal');

            // Ambil seluruh riwayat periode Mode Libur.
            $liburPeriods = $user->modeLiburPeriods()
                ->get(['tanggal_mulai', 'tanggal_selesai'])
                ->map(function ($period) use ($todayString) {
                    return [
                        'mulai' => Carbon::parse(
                            $period->tanggal_mulai
                        )->toDateString(),

                        'selesai' => $period->tanggal_selesai
                            ? Carbon::parse(
                                $period->tanggal_selesai
                            )->toDateString()
                            : $todayString,
                    ];
                });

            // Memeriksa apakah suatu tanggal termasuk Mode Libur.
            $isLiburDate = function (string $date) use ($liburPeriods) {
                foreach ($liburPeriods as $period) {
                    if (
                        $date >= $period['mulai'] &&
                        $date <= $period['selesai']
                    ) {
                        return true;
                    }
                }

                return false;
            };

            $run = 0;
            $runStart = null;
            $lastComplete = null;

            // Periksa kondisi hari ini.
            $todayIsLibur = $isLiburDate($todayString);

            $todayComplete = (int) (
                $completeDays[$todayString] ?? 0
            ) >= 5;

            $checkDate = $today->copy();

            // Hari ini belum lengkap atau sedang Mode Libur:
            // pemeriksaan dimulai dari kemarin.
            if ($todayIsLibur || !$todayComplete) {
                $checkDate->subDay();
            }

            // Hitung streak secara mundur.
            while (true) {

                $dateString = $checkDate->toDateString();

                // Tanggal Mode Libur dilewati.
                if ($isLiburDate($dateString)) {
                    $checkDate->subDay();
                    continue;
                }

                $isComplete = (int) (
                    $completeDays[$dateString] ?? 0
                ) >= 5;

                // Hari aktif yang tidak memenuhi lima sholat
                // wajib akan memutus rangkaian streak.
                if (!$isComplete) {
                    break;
                }

                $run++;

                // Tanggal terakhir aktif.
                if ($lastComplete === null) {
                    $lastComplete = $dateString;
                }

                // Tanggal awal rangkaian streak.
                $runStart = $dateString;

                $checkDate->subDay();
            }

            // Simpan atau perbarui streak pribadi.
            if ($streak) {

                $streak->update([
                    'jumlah_hari' => $run,
                    'tanggal_mulai' => $runStart,
                    'tgl_terakhir_aktif' => $lastComplete,
                ]);

            } elseif ($run > 0) {

                $streak = Streak::create([
                    'tipe' => 'pribadi',
                    'jumlah_hari' => $run,
                    'tanggal_mulai' => $runStart,
                    'tgl_terakhir_aktif' => $lastComplete,
                ]);

                $streak->anggota()->attach($user->id);
            }

            return [
                'aktif' => $run >= 3,
                'jumlah_hari' => $run,
                'progres_aktivasi' => min($run, 3),
                'tanggal_mulai' => $runStart,
                'tgl_terakhir_aktif' => $lastComplete,
            ];
        });
    }
}
