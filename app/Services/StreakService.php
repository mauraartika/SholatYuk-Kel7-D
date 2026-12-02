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
     * Tanggal mulai Mode Libur tetap dihitung jika lima sholat selesai.
     * Tanggal Mode Libur lainnya dilewati tanpa memutus streak.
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

            // Memeriksa apakah tanggal termasuk periode Mode Libur.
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

            // Memeriksa apakah tanggal merupakan tanggal mulai Mode Libur.
            $isLiburStartDate = function (string $date) use ($liburPeriods) {
                foreach ($liburPeriods as $period) {
                    if ($date === $period['mulai']) {
                        return true;
                    }
                }

                return false;
            };

            $run = 0;
            $runStart = null;
            $lastComplete = null;

            // Periksa apakah lima sholat wajib hari ini sudah selesai.
            $todayComplete = (int) (
                $completeDays[$todayString] ?? 0
            ) >= 5;

            $todayIsLibur = $isLiburDate($todayString);
            $todayIsLiburStart = $isLiburStartDate($todayString);

            $checkDate = $today->copy();

            // Hari ini dapat dihitung jika:
            // 1. Lima sholat wajib sudah selesai.
            // 2. Bukan tanggal Mode Libur, atau merupakan tanggal mulai
            //    Mode Libur yang lima sholatnya sudah selesai.
            $todayCanCount = $todayComplete &&
                (!$todayIsLibur || $todayIsLiburStart);

            $yesterdayString = $today->copy()->subDay()->toDateString();

            $todayIsFirstActiveAfterLibur = $liburPeriods->contains(
                fn($period) => $period['selesai'] === $yesterdayString
            );

            if (!$todayCanCount && !$todayIsFirstActiveAfterLibur) {
                $checkDate->subDay();
            }

            if (!$todayCanCount && $todayIsFirstActiveAfterLibur) {
                $checkDate = null;
            }

            // Hitung streak secara mundur.
            while ($checkDate !== null) {

                $dateString = $checkDate->toDateString();

                $isComplete = (int) (
                    $completeDays[$dateString] ?? 0
                ) >= 5;

                $dateIsLibur = $isLiburDate($dateString);
                $dateIsLiburStart = $isLiburStartDate($dateString);

                // Tanggal Mode Libur selain tanggal mulainya dilewati.
                if ($dateIsLibur && !$dateIsLiburStart) {
                    $checkDate->subDay();
                    continue;
                }

                // Tanggal mulai Mode Libur yang belum menyelesaikan
                // lima sholat wajib juga dilewati.
                if ($dateIsLiburStart && !$isComplete) {
                    $checkDate->subDay();
                    continue;
                }

                // Hari aktif yang tidak memenuhi lima sholat wajib
                // akan memutus rangkaian streak.
                if (!$isComplete) {
                    break;
                }

                $run++;

                // Tanggal terakhir yang berhasil menyelesaikan
                // lima sholat wajib.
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
