<?php

namespace App\Http\Controllers;

use App\Services\StreakService;
use App\Models\IbadahSholat;
use App\Models\JenisIbadah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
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

        // Khusus pencatatan sholat wajib dari Homepage UC-04.
        // Penanda sumber bukan pengganti autentikasi atau validasi.
        $dariHomepage = $jenisIbadah->kategori === 'wajib'
            && $request->input('sumber') === 'homepage_uc04';

        // UC-04: validasi waktu hanya ketika menandai sholat wajib.
        if ($jenisIbadah->kategori === 'wajib' && $validated['status'] === 'selesai') {
            if ($dariHomepage) {
                $lokasi = $request->validate([
                    'latitude' => ['required', 'numeric', 'between:-90,90'],
                    'longitude' => ['required', 'numeric', 'between:-180,180'],
                ]);

                $jam = $this->jamSholat(
                    $jenisIbadah->nama_ibadah,
                    $user,
                    (float) $lokasi['latitude'],
                    (float) $lokasi['longitude']
                );

                if ($jam === null) {
                    return response()->json([
                        'message' => 'Pencatatan tidak dapat dilakukan karena jadwal sholat tidak tersedia.',
                    ], 422);
                }
            } else {
                // Pertahankan perilaku lama pada halaman lain.
                $jam = $this->jamSholat($jenisIbadah->nama_ibadah, $user);
            }

            if ($jam && now()->format('H:i') < substr($jam, 0, 5)) {
                return response()->json([
                    'message' => 'Pencatatan tidak dapat dilakukan karena waktu sholat belum tiba.',
                ], 422);
            }
        }

        $simpan = function () use ($user, $validated, $streakService) {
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

            return [$ibadah, $streak];
        };

        // Transaction tambahan hanya untuk request Homepage UC-04.
        [$ibadah, $streak] = $dariHomepage
            ? DB::transaction($simpan)
            : $simpan();

        $dataIbadah = $ibadah->toArray();
        $dataIbadah['tanggal'] = $ibadah->tanggal->format('Y-m-d');

        return response()->json([
            'message' => 'Catatan ibadah berhasil disimpan.',
            'data' => $dataIbadah,
            'streak' => $streak,
        ], 201);
    }

    // Jam mulai sholat hari ini dari API Aladhan
    private function jamSholat(
        string $nama,
        $user,
        ?float $latitude = null,
        ?float $longitude = null
    ): ?string {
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

        $pakaiLokasiHomepage = $latitude !== null && $longitude !== null;

        $lat = $pakaiLokasiHomepage
            ? $latitude
            : ($user->latitude ?: -7.2575);

        $lon = $pakaiLokasiHomepage
            ? $longitude
            : ($user->longitude ?: 112.7521);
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

        // Khusus Homepage: jadwal harus valid dan sesuai lokasi.
        if (
            $pakaiLokasiHomepage
            && (
                !is_array($jadwal)
                || !isset($jadwal[$kunci])
                || !is_string($jadwal[$kunci])
                || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d/', $jadwal[$kunci])
            )
        ) {
            return null;
        }

        // cadangan (perkiraan Surabaya) untuk pemanggil lama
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
