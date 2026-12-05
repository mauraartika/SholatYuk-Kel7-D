<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\StreakService;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class StatistikController extends Controller
{
    public function index(StreakService $streakService): JsonResponse
    {
        /** @var User $user */
        $user = auth()->user();

        $today = Carbon::today();
        $accountCreated = Carbon::parse($user->created_at)->startOfDay();

        // Rentang penghitungan tidak boleh dimulai sebelum akun dibuat.
        $startDate = $accountCreated->copy();

        // Jika tanggal akun dibuat berada di masa depan akibat data tidak valid.
        if ($startDate->greaterThan($today)) {
            $startDate = $today->copy();
        }

        // Ambil seluruh periode Mode Libur pengguna.
        $liburPeriods = $user->modeLiburPeriods()
            ->get(['tanggal_mulai', 'tanggal_selesai']);

        // Hitung hari aktif sejak akun dibuat.
        // Tanggal mulai Mode Libur tetap dihitung sebagai hari aktif.
        $totalDays = $startDate->diffInDays($today) + 1;
        $excludedDates = [];

        foreach ($liburPeriods as $period) {
            $liburStart = Carbon::parse($period->tanggal_mulai);
            $liburEnd = $period->tanggal_selesai
                ? Carbon::parse($period->tanggal_selesai)
                : $today->copy();

            // Tanggal setelah tanggal mulai Mode Libur sampai akhir
            // periode dikecualikan dari target konsistensi.
            $excludedStart = $liburStart->copy()->addDay();

            if ($excludedStart->lt($startDate)) {
                $excludedStart = $startDate->copy();
            }

            if ($liburEnd->gt($today)) {
                $liburEnd = $today->copy();
            }

            if ($excludedStart->gt($liburEnd)) {
                continue;
            }

            foreach (
                CarbonPeriod::create($excludedStart, $liburEnd)
                as $date
            ) {
                $excludedDates[$date->toDateString()] = true;
            }
        }

        $activeDays = max(0, $totalDays - count($excludedDates));
        $targetPrayers = $activeDays * 5;

        $excludedDateList = array_keys($excludedDates);

        // Hitung seluruh catatan ibadah yang selesai sejak akun dibuat.
        $totals = DB::table('ibadah_sholat')
            ->join(
                'jenis_ibadah',
                'ibadah_sholat.jenis_ibadah_id',
                '=',
                'jenis_ibadah.id'
            )
            ->where('ibadah_sholat.user_id', $user->id)
            ->where('ibadah_sholat.status', 'selesai')
            ->whereBetween('ibadah_sholat.tanggal', [
                $startDate->toDateString(),
                $today->toDateString(),
            ])
            ->where(function ($query) use ($user, $excludedDateList) {
                $query->where(function ($wajib) use ($excludedDateList) {
                    $wajib->where('jenis_ibadah.kategori', 'wajib')
                        ->whereNull('jenis_ibadah.user_id');

                    if (!empty($excludedDateList)) {
                        $wajib->whereNotIn(
                            'ibadah_sholat.tanggal',
                            $excludedDateList
                        );
                    }
                })->orWhere(function ($sunnah) use ($user) {
                    $sunnah->where('jenis_ibadah.kategori', 'sunnah')
                        ->where(function ($owner) use ($user) {
                            $owner->whereNull('jenis_ibadah.user_id')
                                ->orWhere('jenis_ibadah.user_id', $user->id);
                        });
                });
            })
            ->select('jenis_ibadah.kategori')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('jenis_ibadah.kategori')
            ->pluck('total', 'kategori');

        $totalWajib = (int) ($totals['wajib'] ?? 0);
        $totalSunnah = (int) ($totals['sunnah'] ?? 0);

        $consistency = $targetPrayers > 0
            ? round(($totalWajib / $targetPrayers) * 100, 2)
            : 0;

        // Grafik harian: tujuh hari terakhir.
        $dailyStart = $today->copy()->subDays(6);

        $dailyData = $this->completedCounts(
            $user,
            $dailyStart,
            $today
        );

        $dailyChart = [];

        foreach (CarbonPeriod::create($dailyStart, $today) as $date) {
            $key = $date->toDateString();

            $dailyChart[] = [
                'label' => $date->translatedFormat('D, d M'),
                'tanggal' => $key,
                'wajib_selesai' => $dailyData[$key]['wajib'] ?? 0,
                'sunnah_selesai' => $dailyData[$key]['sunnah'] ?? 0,
            ];
        }

        // Grafik mingguan: empat minggu kalender terakhir.
        $weeklyStart = $today->copy()
            ->startOfWeek(Carbon::MONDAY)
            ->subWeeks(3);

        $weeklyData = $this->completedCounts(
            $user,
            $weeklyStart,
            $today
        );

        $weeklyChart = [];

        for ($i = 0; $i < 4; $i++) {
            $weekStart = $weeklyStart->copy()->addWeeks($i);
            $weekEnd = $weekStart->copy()->endOfWeek(Carbon::SUNDAY);

            $weeklyChart[] = [
                'label' => $weekStart->format('d M'),
                'tanggal_mulai' => $weekStart->toDateString(),
                'tanggal_selesai' => $weekEnd->toDateString(),
                'wajib_selesai' => 0,
                'sunnah_selesai' => 0,
            ];
        }

        foreach ($weeklyData as $date => $counts) {
            $dateObject = Carbon::parse($date);
            $weekIndex = (int) floor(
                $weeklyStart->diffInDays($dateObject) / 7
            );

            if (isset($weeklyChart[$weekIndex])) {
                $weeklyChart[$weekIndex]['wajib_selesai'] += $counts['wajib'];
                $weeklyChart[$weekIndex]['sunnah_selesai'] += $counts['sunnah'];
            }
        }

        // Grafik bulanan: enam bulan kalender terakhir.
        $monthlyStart = $today->copy()
            ->startOfMonth()
            ->subMonths(5);

        $monthlyData = $this->completedCounts(
            $user,
            $monthlyStart,
            $today
        );

        $monthlyChart = [];

        for ($i = 0; $i < 6; $i++) {
            $month = $monthlyStart->copy()->addMonths($i);

            $monthlyChart[] = [
                'label' => $month->translatedFormat('M Y'),
                'bulan' => $month->format('Y-m'),
                'wajib_selesai' => 0,
                'sunnah_selesai' => 0,
            ];
        }

        foreach ($monthlyData as $date => $counts) {
            $monthKey = Carbon::parse($date)->format('Y-m');

            foreach ($monthlyChart as &$item) {
                if ($item['bulan'] === $monthKey) {
                    $item['wajib_selesai'] += $counts['wajib'];
                    $item['sunnah_selesai'] += $counts['sunnah'];
                    break;
                }
            }

            unset($item);
        }

        // Gunakan service streak yang sudah ada.
        $streak = $streakService->sync($user);

        return response()->json([
            'message' => 'Statistik ibadah berhasil diambil.',
            'summary' => [
                'total_sholat_wajib' => $totalWajib,
                'total_sholat_sunnah' => $totalSunnah,
                'hari_aktif' => $activeDays,
                'target_sholat_wajib' => $targetPrayers,
                'persentase_konsistensi' => $consistency,
            ],
            'streak' => $streak,
            'charts' => [
                'harian' => $dailyChart,
                'mingguan' => $weeklyChart,
                'bulanan' => $monthlyChart,
            ],
        ]);
    }

    /**
     * Mengambil jumlah sholat selesai per tanggal dan kategori.
     */
    private function completedCounts(
        User $user,
        Carbon $start,
        Carbon $end
    ): array {
        $rows = DB::table('ibadah_sholat')
            ->join(
                'jenis_ibadah',
                'ibadah_sholat.jenis_ibadah_id',
                '=',
                'jenis_ibadah.id'
            )
            ->where('ibadah_sholat.user_id', $user->id)
            ->where('ibadah_sholat.status', 'selesai')
            ->whereBetween('ibadah_sholat.tanggal', [
                $start->toDateString(),
                $end->toDateString(),
            ])
            ->where(function ($query) use ($user) {
                $query->where(function ($wajib) {
                    $wajib->where('jenis_ibadah.kategori', 'wajib')
                        ->whereNull('jenis_ibadah.user_id');
                })->orWhere(function ($sunnah) use ($user) {
                    $sunnah->where('jenis_ibadah.kategori', 'sunnah')
                        ->where(function ($owner) use ($user) {
                            $owner->whereNull('jenis_ibadah.user_id')
                                ->orWhere('jenis_ibadah.user_id', $user->id);
                        });
                });
            })
            ->select('ibadah_sholat.tanggal', 'jenis_ibadah.kategori')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('ibadah_sholat.tanggal', 'jenis_ibadah.kategori')
            ->get();

        $result = [];

        foreach ($rows as $row) {
            $date = Carbon::parse($row->tanggal)->toDateString();

            $result[$date] ??= [
                'wajib' => 0,
                'sunnah' => 0,
            ];

            $result[$date][$row->kategori] = (int) $row->total;
        }

        return $result;
    }
}
