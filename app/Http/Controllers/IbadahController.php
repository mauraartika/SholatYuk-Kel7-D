<?php

namespace App\Http\Controllers;

use App\Services\StreakService;
use App\Models\IbadahSholat;
use App\Models\JenisIbadah;
use App\Models\JadwalSholat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
        $jenisIbadah = JenisIbadah::findOrFail(
            $validated['jenis_ibadah_id']
        );

        // UC-04 & UC-05: Mode Libur menolak pencatatan wajib maupun sunnah
        if ($user->mode_libur) {
            return response()->json([
                'message' => 'Pencatatan tidak dapat dilakukan karena Mode Libur aktif.',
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

            // Jika tabel jadwal_sholat belum terisi, validasi jam dilewati
            if ($jadwal) {
                if (now()->format('H:i:s') < $jadwal->waktu_mulai) {
                    return response()->json([
                        'message' => 'Pencatatan tidak dapat dilakukan karena waktu sholat belum tiba.',
                    ], 422);
                }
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
}
