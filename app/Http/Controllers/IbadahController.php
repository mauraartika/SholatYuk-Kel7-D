<?php

namespace App\Http\Controllers;

use App\Services\StreakService;
use App\Models\IbadahSholat;
use App\Models\JenisIbadah;
use App\Models\JadwalSholat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;

class IbadahController extends Controller
{
    // Menampilkan riwayat ibadah pengguna
    public function index(Request $request)
    {
        $user = Auth::user();

        $riwayat = $user->ibadahSholat()
            ->with('jenisIbadah')
            ->orderByDesc('tanggal')
            ->get()
            ->map(function ($ibadah) {
                $data = $ibadah->toArray();
                $data['tanggal'] = $ibadah->tanggal->format('Y-m-d');

                return $data;
            });

        return response()->json([
            'message' => 'Riwayat ibadah berhasil diambil.',
            'data' => $riwayat,
        ]);
    }

    // Menyimpan atau memperbarui catatan ibadah
    public function store(Request $request, StreakService $streakService)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'jenis_ibadah_id' => [
                'required',
                'integer',
                Rule::exists('jenis_ibadah', 'id')
                    ->where(function ($query) use ($user) {
                        $query->whereNull('user_id')
                            ->orWhere('user_id', $user->id);
                    }),
            ],
            'tanggal' => ['required', 'date', 'date_format:Y-m-d', 'in:' . now()->toDateString()],
            'waktu_pelaksanaan' => ['nullable', 'date_format:H:i'],
            'status' => ['required', Rule::in(['selesai', 'belum'])],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        // Periksa kategori ibadah
        $jenisIbadah = JenisIbadah::findOrFail($validated['jenis_ibadah_id']);

        // UC-04 & UC-05: Mode Libur menolak pencatatan wajib maupun sunnah
        if ($user->mode_libur) {
            $message = $jenisIbadah->kategori === 'wajib'
                ? 'Pencatatan sholat wajib dijeda selama Mode Libur aktif.'
                : 'Pencatatan tidak dapat dilakukan karena Mode Libur aktif.';

            return response()->json([
                'message' => $message,
            ], 403);
        }

        // UC-04: waktu sholat wajib harus sudah tiba
        if ($jenisIbadah->kategori === 'wajib' && $validated['status'] === 'selesai') {
            $jadwal = JadwalSholat::whereDate('tanggal', $validated['tanggal'])
                ->whereRaw('LOWER(nama_sholat) = ?', [strtolower($jenisIbadah->nama_ibadah)])
                ->get()
                // pilih jadwal yang lokasinya paling dekat dengan pengguna
                ->sortBy(fn ($j) => abs($j->latitude - $user->latitude) + abs($j->longitude - $user->longitude))
                ->first();

            // Jika tabel jadwal_sholat belum terisi, pakai jam dari API
            $jam = $jadwal?->waktu_mulai ?? $this->jamSholat($jenisIbadah->nama_ibadah, $user);

            if ($jam && now()->format('H:i') < substr($jam, 0, 5)) {
                return response()->json([
                    'message' => 'Pencatatan tidak dapat dilakukan karena waktu sholat belum tiba.',
                ], 422);
            }

            if ($jadwal) {
                $validated['jadwal_id'] = $jadwal->id;
            }
        }

        $ibadah = IbadahSholat::updateOrCreate(
            [
                'user_id' => $user->id,
                'jenis_ibadah_id' => $validated['jenis_ibadah_id'],
                'tanggal' => $validated['tanggal'],
            ],
            $validated
        );

        $streak = $streakService->sync($user);

        $ibadah->load('jenisIbadah');

        $dataIbadah = $ibadah->toArray();
        $dataIbadah['tanggal'] = $ibadah->tanggal->format('Y-m-d');

        return response()->json([
            'message' => 'Catatan ibadah berhasil disimpan.',
            'data' => $dataIbadah,
            'streak' => $streak,
        ], 201);
    }

    // Jam mulai sholat hari ini dari API Aladhan
    private function jamSholat(string $nama, $user): ?string
    {
        $kunci = [
            'subuh' => 'Fajr',
            'dzuhur' => 'Dhuhr',
            'ashar' => 'Asr',
            'maghrib' => 'Maghrib',
            'isya' => 'Isha',
        ][strtolower($nama)] ?? null;

        if (!$kunci) {
            return null;
        }

        $lat = $user->latitude ?: -7.2575;
        $lon = $user->longitude ?: 112.7521;
        $tanggal = now()->format('d-m-Y');

        try {
            $jadwal = Cache::remember(
                "jadwal:$tanggal:$lat:$lon",
                now()->endOfDay(),
                fn () => Http::timeout(5)
                    ->get("https://api.aladhan.com/v1/timings/$tanggal", [
                        'latitude' => $lat,
                        'longitude' => $lon,
                        'method' => 20,
                    ])->throw()->json('data.timings')
            );
        } catch (\Throwable $e) {
            $jadwal = null;
        }

        // cadangan (perkiraan Surabaya) jika API tidak bisa diakses
        $jadwal ??= [
            'Fajr' => '03:55',
            'Dhuhr' => '11:28',
            'Asr' => '14:55',
            'Maghrib' => '17:40',
            'Isha' => '18:55',
        ];

        return substr($jadwal[$kunci], 0, 5);
    }
}
