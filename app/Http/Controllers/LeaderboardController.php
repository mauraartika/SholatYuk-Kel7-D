<?php

namespace App\Http\Controllers;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LeaderboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        // Validasi periode leaderboard.
        $periode = $request->query('periode', 'mingguan');

        if (!in_array($periode, ['mingguan', 'bulanan', 'keseluruhan'], true)) {
            $periode = 'mingguan';
        }

        // Tentukan batas tanggal berdasarkan periode.
        $hariIni = Carbon::today();

        $tanggalMulai = match ($periode) {
            'mingguan' => $hariIni->copy()->startOfWeek(Carbon::MONDAY),
            'bulanan' => $hariIni->copy()->startOfMonth(),
            'keseluruhan' => null,
        };

        $tanggalSelesai = $hariIni->copy();

        // Ambil pengguna dengan gender yang sama.
        $peringkat = User::query()
            ->where('gender', $user->gender)
            ->select([
                'users.id',
                'users.name',
                'users.gender',
            ])
            ->selectSub(function ($query) use (
                $tanggalMulai,
                $tanggalSelesai
            ) {
                $query->from('ibadah_sholat')
                    ->join(
                        'jenis_ibadah',
                        'ibadah_sholat.jenis_ibadah_id',
                        '=',
                        'jenis_ibadah.id'
                    )
                    ->whereColumn(
                        'ibadah_sholat.user_id',
                        'users.id'
                    )
                    ->whereNull('jenis_ibadah.user_id')
                    ->where('ibadah_sholat.status', 'selesai')
                    ->whereDate(
                        'ibadah_sholat.tanggal',
                        '<=',
                        $tanggalSelesai->toDateString()
                    )
                    ->when($tanggalMulai, function ($query) use (
                        $tanggalMulai
                    ) {
                        $query->whereDate(
                            'ibadah_sholat.tanggal',
                            '>=',
                            $tanggalMulai->toDateString()
                        );
                    })
                    ->selectRaw("
                        COALESCE(
                            SUM(
                                CASE
                                    WHEN jenis_ibadah.kategori = 'wajib' THEN 10
                                    ELSE 0
                                END
                            ),
                            0
                        )
                    ");
            }, 'total_poin')
            ->orderByDesc('total_poin')
            ->orderBy('users.name')
            ->get();

        // Ambil streak pribadi masing-masing pengguna.
        $streakPribadi = DB::table('streak_anggota')
            ->join(
                'streak',
                'streak_anggota.streak_id',
                '=',
                'streak.id'
            )
            ->where('streak.tipe', 'pribadi')
            ->whereIn(
                'streak_anggota.user_id',
                $peringkat->pluck('id')
            )
            ->select(
                'streak_anggota.user_id',
                'streak.jumlah_hari'
            )
            ->get()
            ->keyBy('user_id');

        // Bentuk data akhir untuk halaman leaderboard.
        $peringkat = $peringkat->map(function ($peserta) use (
            $streakPribadi,
            $user
        ) {
            $peserta->total_poin = (int) $peserta->total_poin;

            $peserta->streak = (int) (
                $streakPribadi[$peserta->id]->jumlah_hari ?? 0
            );

            $peserta->inisial = collect(
                preg_split('/\s+/', trim($peserta->name))
            )
                ->filter()
                ->take(2)
                ->map(fn($kata) => mb_strtoupper(mb_substr($kata, 0, 1)))
                ->implode('');

            $peserta->is_me = $peserta->id === $user->id;

            return $peserta;
        });

        // Tambahkan nomor peringkat.
        $peringkat = $peringkat->values();

        foreach ($peringkat as $index => $peserta) {
            $peserta->rank = $index + 1;
        }

        return view('leaderboard', [
            'peringkat' => $peringkat,
            'periode' => $periode,
            'pengguna' => $user,
        ]);
    }
}
