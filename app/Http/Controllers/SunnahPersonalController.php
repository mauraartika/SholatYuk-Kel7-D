<?php

namespace App\Http\Controllers;

use App\Models\JenisIbadah;
use App\Models\PreferensiSunnah;
use App\Services\SunnahReminderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SunnahPersonalController extends Controller
{
    private function katalogPengguna($user)
    {
        return JenisIbadah::where('kategori', 'sunnah')
            ->where(fn ($q) => $q
                ->whereNull('user_id')
                ->orWhere('user_id', $user->id));
    }

    public function index(
        Request $request,
        SunnahReminderService $service
    ) {
        $user = $request->user();

        $catatan = $service->catatanHariIni($user);

        $pref = $service->pilihan($user)
            ->get()
            ->keyBy('jenis_ibadah_id');

        $data = $this->katalogPengguna($user)
            ->orderBy('id')
            ->get()
            ->map(function ($item) use ($pref, $catatan) {

                $p = $pref->get($item->id);

                $record = $catatan[$item->id] ?? null;

                $key = strtolower(trim(
                    preg_replace(
                        '/^sholat\s+/i',
                        '',
                        $item->nama_ibadah
                    )
                ));

                return [
                    'id' => $item->id,

                    'nama_ibadah' => $item->nama_ibadah,

                    'keterangan' => $item->keterangan,

                    'pribadi' => $item->user_id !== null,

                    'panduan' => $item->user_id === null
                        ? config('sunnah.catalog')[$key] ?? null
                        : null,

                    'dipilih' => (bool) $p,

                    'reminder_aktif' => (bool) (
                        $p?->reminder_aktif
                    ),

                    'jam_reminder' => $p?->jam_reminder
                        ? substr((string) $p->jam_reminder, 0, 5)
                        : null,

                    'selesai' => (bool) $record,

                    'jam_catatan' => $record?->updated_at
                        ?->copy()
                        ->timezone(config('sunnah.timezone'))
                        ->format('H:i'),
                ];
            });

        return response()->json([
            'data' => $data,
            'ringkasan' => $service->ringkasan($user),
        ]);
    }

    public function simpan(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'pilihan' => [
                'present',
                'array',
                'max:100',
            ],

            'pilihan.*.jenis_ibadah_id' => [
                'required',
                'integer',
                'distinct',
            ],

            'pilihan.*.reminder_aktif' => [
                'required',
                'boolean',
            ],

            'pilihan.*.jam_reminder' => [
                'nullable',
                'date_format:H:i',
            ],
        ]);

        $ids = $this->katalogPengguna($user)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        foreach ($validated['pilihan'] as $item) {

            if (
                !in_array(
                    (int) $item['jenis_ibadah_id'],
                    $ids,
                    true
                )
            ) {
                throw ValidationException::withMessages([
                    'pilihan' =>
                        'Jenis ibadah tidak tersedia untuk akun ini.',
                ]);
            }

            if (
                $item['reminder_aktif'] &&
                empty($item['jam_reminder'])
            ) {
                throw ValidationException::withMessages([
                    'pilihan' =>
                        'Isi jam untuk reminder yang aktif.',
                ]);
            }
        }

        DB::transaction(function () use ($user, $validated) {

            DB::table('users')
                ->where('id', $user->id)
                ->lockForUpdate()
                ->first();

            PreferensiSunnah::where('user_id', $user->id)
                ->update([
                    'is_aktif' => false,
                ]);

            foreach ($validated['pilihan'] as $item) {

                PreferensiSunnah::updateOrCreate(
                    [
                        'user_id' => $user->id,

                        'jenis_ibadah_id' =>
                            $item['jenis_ibadah_id'],
                    ],
                    [
                        'is_aktif' => true,

                        'reminder_aktif' =>
                            $item['reminder_aktif'],

                        'jam_reminder' =>
                            $item['reminder_aktif']
                                ? $item['jam_reminder']
                                : null,
                    ]
                );
            }
        });

        return response()->json([
            'message' => 'Pilihan ibadah berhasil disimpan.',
        ]);
    }

    public function ringkasan(
        Request $request,
        SunnahReminderService $service
    ) {
        return response()->json(
            $service->ringkasan($request->user())
        );
    }

    public function reminder(
        Request $request,
        SunnahReminderService $service
    ) {
        $hasil = [];

        foreach (
            $service->jatuhTempo($request->user()) as $p
        ) {
            if ($service->klaim($p, 'app')) {

                $hasil[] = [
                    'nama' => $p->jenisIbadah->nama_ibadah,

                    'jam' => substr(
                        (string) $p->jam_reminder,
                        0,
                        5
                    ),
                ];
            }
        }

        return response()->json([
            'data' => $hasil,
        ]);
    }
}
