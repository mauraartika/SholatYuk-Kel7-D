<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ProfileController extends Controller
{
    public function index()
    {
        return view('profile');
    }

    public function updatePreferences(Request $request)
    {
        $user = Auth::user();

        DB::transaction(function () use ($request, $user) {

            // Ambil dan kunci data pengguna selama transaksi.
            $user = $user->newQuery()
                ->whereKey($user->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $modeLiburSebelumnya = (bool) $user->mode_libur;
            $modeLiburSekarang = $request->boolean('mode_libur');

            // Validasi khusus Mode Libur.
            // Hanya pengguna perempuan yang boleh mengaktifkannya.
            if ($modeLiburSekarang && $user->gender !== 'P') {
                abort(403, 'Mode Libur hanya tersedia bagi pengguna perempuan.');
            }

            $tanggalHariIni = Carbon::today()->toDateString();

            // Aktivasi Mode Libur.
            if (!$modeLiburSebelumnya && $modeLiburSekarang) {
                $user->tgl_mulai_libur = $tanggalHariIni;

                $user->modeLiburPeriods()->create([
                    'tanggal_mulai' => $tanggalHariIni,
                    'tanggal_selesai' => null,
                ]);
            }

            // Deaktivasi Mode Libur.
            if ($modeLiburSebelumnya && !$modeLiburSekarang) {

                if ($user->tgl_mulai_libur) {

                    $periodeAktif = $user->modeLiburPeriods()
                        ->whereNull('tanggal_selesai')
                        ->orderByDesc('tanggal_mulai')
                        ->first();

                    if ($periodeAktif) {

                        $periodeAktif->update([
                            'tanggal_selesai' => $tanggalHariIni,
                        ]);
                    } else {

                        // Fallback untuk data lama yang belum memiliki
                        // catatan periode Mode Libur.
                        $user->modeLiburPeriods()->create([
                            'tanggal_mulai' => $user->tgl_mulai_libur,
                            'tanggal_selesai' => $tanggalHariIni,
                        ]);
                    }
                }

                $user->tgl_mulai_libur = null;
            }

            $user->mode_libur = $modeLiburSekarang;

            // Pengaturan DND.
            $user->dnd = $request->boolean('dnd');

            // Jika DND aktif, semua notifikasi dinonaktifkan.
            if ($user->dnd) {
                $user->notif_adzan_aktif = false;
                $user->notif_dalil_aktif = false;
            } else {
                // Jika DND tidak aktif, ikuti preferensi pengguna.
                $user->notif_adzan_aktif =
                    $request->boolean('notif_adzan_aktif');

                $user->notif_dalil_aktif =
                    $request->boolean('notif_dalil_aktif');
            }

            $user->save();
        });

        return back()->with(
            'success',
            'Preferensi berhasil diperbarui!'
        );
    }
}
