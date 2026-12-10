<?php

namespace App\Http\Controllers;

use App\Models\Pertemanan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;

class ProfileController extends Controller
{
    public function index()
    {
        return view('profile');
    }

    public function updatePreferences(Request $request)
    {
        $user = Auth::user();

        // UC-06 alt 1: tampilkan pesan di Halaman Profile
        if ($request->boolean('mode_libur') && $user->gender !== 'P') {
            return back()->with('error', 'Mode Libur hanya tersedia bagi pengguna perempuan.');
        }

        DB::transaction(function () use ($request, $user) {
            $user = $user->newQuery()
                ->whereKey($user->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $modeLiburSebelumnya = (bool) $user->mode_libur;
            $modeLiburSekarang = $request->boolean('mode_libur');

            $tanggalHariIni = Carbon::today()->toDateString();

            if (!$modeLiburSebelumnya && $modeLiburSekarang) {
                $user->tgl_mulai_libur = $tanggalHariIni;

                $user->modeLiburPeriods()->create([
                    'tanggal_mulai' => $tanggalHariIni,
                    'tanggal_selesai' => null,
                ]);
            }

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
                        $user->modeLiburPeriods()->create([
                            'tanggal_mulai' => $user->tgl_mulai_libur,
                            'tanggal_selesai' => $tanggalHariIni,
                        ]);
                    }
                }

                $user->tgl_mulai_libur = null;
            }

            // UC-06: sholat wajib hari ini yang belum ditandai menjadi "libur"
            if (!$modeLiburSebelumnya && $modeLiburSekarang) {
                $wajib = \App\Models\JenisIbadah::where('kategori', 'wajib')->whereNull('user_id')->pluck('id');

                foreach ($wajib as $jenisId) {
                    $catatan = $user->ibadahSholat()
                        ->where('jenis_ibadah_id', $jenisId)
                        ->whereDate('tanggal', $tanggalHariIni)
                        ->first();

                    if (!$catatan) {
                        $user->ibadahSholat()->create([
                            'jenis_ibadah_id' => $jenisId,
                            'tanggal' => $tanggalHariIni,
                            'status' => 'libur',
                        ]);
                    } elseif ($catatan->status !== 'selesai') {
                        $catatan->update(['status' => 'libur']);
                    }
                }
            }

            // UC-06 alt 3: kembalikan menjadi "belum"
            if ($modeLiburSebelumnya && !$modeLiburSekarang) {
                $user->ibadahSholat()
                    ->whereDate('tanggal', $tanggalHariIni)
                    ->where('status', 'libur')
                    ->update(['status' => 'belum']);
            }

            $user->mode_libur = $modeLiburSekarang;
            $user->dnd = $request->boolean('dnd');

            if ($user->dnd) {
                $user->notif_adzan_aktif = false;
                $user->notif_dalil_aktif = false;
            } else {
                $user->notif_adzan_aktif = $request->boolean('notif_adzan_aktif');
                $user->notif_dalil_aktif = $request->boolean('notif_dalil_aktif');
            }

            $user->save();
        });

        return back()->with('success', 'Preferensi berhasil diperbarui!');
    }

    private function getMockDeviceContacts(): array
    {
        return [
            ['nama_kontak' => 'Azka Hilmy (Teman Kampus)', 'no_hp' => '081234567801', 'email' => 'azka.hilmy@example.com'],
            ['nama_kontak' => 'Bryan Domani', 'no_hp' => '081234567802', 'email' => 'bryan.domani@example.com'],
            ['nama_kontak' => 'Ghazi Al Farel', 'no_hp' => '081234567803', 'email' => 'ghazi.farel@example.com'],
            ['nama_kontak' => 'Nadia Safira', 'no_hp' => '081234567804', 'email' => 'nadia.safira@example.com'],
            ['nama_kontak' => 'Aisyah Putri', 'no_hp' => '081234567805', 'email' => 'aisyah.putri@example.com'],
            ['nama_kontak' => 'Raffa Dirga (Belum Daftar)', 'no_hp' => '081234567899', 'email' => 'raffa.unregistered@example.com'],
        ];
    }

    public function contactSettings()
    {
        $this->ensureContactSyncReady();

        /** @var \App\Models\User $user */
        $user = Auth::user();
    $syncedContacts = $user->sync_kontak ? $this->matchContactsWithUsers($user) : [];

        return view('profile-contact', [
            'user' => $user,
            'syncedContacts' => $syncedContacts,
        ]);
    }

    public function syncContacts(Request $request)
    {
        $this->ensureContactSyncReady();

        $request->validate([
            'consent' => 'required|in:allow,dont_allow,blocked_demo',
        ]);

        /** @var \App\Models\User $user */
        $user = Auth::user();

        if ($request->consent === 'blocked_demo') {
            return redirect()
                ->route('profile.contact')
                ->with('error', 'Akses kontak ditolak oleh sistem operasi perangkat. Aktifkan izin kontak melalui pengaturan perangkat terlebih dahulu.');
        }

        if ($request->consent === 'dont_allow') {
            $user->update(['sync_kontak' => false]);

            return redirect()
                ->route('profile.contact')
                ->with('info', 'Sinkronisasi kontak dibatalkan. Daftar pertemanan tetap tanpa perubahan.');
        }

        $user->update(['sync_kontak' => true]);
        $matched = $this->matchContactsWithUsers($user);
        $tanggalHariIni = Carbon::today()->toDateString();
        $addedCount = 0;

        foreach ($matched as $item) {
            if ($item['status'] === 'eligible') {
                $friendId = $item['account']->id;

                Pertemanan::updateOrCreate(
                    [
                        'pengguna1_id' => min($user->id, $friendId),
                        'pengguna2_id' => max($user->id, $friendId),
                    ],
                    [
                        'pengirim_id' => $user->id,
                        'status' => 'diterima',
                        'tanggal_pertemanan' => $tanggalHariIni,
                    ]
                );

                $addedCount++;
            }
        }

        $message = $addedCount > 0
            ? "Kontak berhasil terhubung! {$addedCount} teman sesama gender otomatis ditambahkan ke daftar pertemanan."
            : 'Kontak berhasil terhubung! Semua kontak sesama gender yang terdaftar sudah ada di daftar pertemananmu.';

        return redirect()
            ->route('profile.contact')
            ->with('success', $message);
    }

    private function matchContactsWithUsers(User $currentUser): array
    {
        $results = [];

        foreach ($this->getMockDeviceContacts() as $contact) {
            $matchedUser = User::where('id', '!=', $currentUser->id)
                ->where(function ($q) use ($contact) {
                    $q->where('no_hp', $contact['no_hp'])
                        ->orWhere('email', $contact['email']);
                })
                ->first();

            if (!$matchedUser) {
                $results[] = [
                    'contact_name' => $contact['nama_kontak'],
                    'phone' => $contact['no_hp'],
                    'account' => null,
                    'status' => 'unregistered',
                ];

                continue;
            }

            if ($matchedUser->gender !== $currentUser->gender) {
                $results[] = [
                    'contact_name' => $contact['nama_kontak'],
                    'phone' => $contact['no_hp'],
                    'account' => $matchedUser,
                    'status' => 'different_gender',
                ];

                continue;
            }

            $existingFriend = Pertemanan::where('pengguna1_id', min($currentUser->id, $matchedUser->id))
                ->where('pengguna2_id', max($currentUser->id, $matchedUser->id))
                ->where('status', 'diterima')
                ->first();

            $results[] = [
                'contact_name' => $contact['nama_kontak'],
                'phone' => $contact['no_hp'],
                'account' => $matchedUser,
                'status' => $existingFriend ? 'connected' : 'eligible',
            ];
        }

        return $results;
    }
    private function ensureContactSyncReady(): void
    {
    if (!Schema::hasColumn('users', 'no_hp') || !Schema::hasColumn('users', 'sync_kontak')) {
        Artisan::call('migrate', ['--force' => true]);
        }

    if (!app()->runningUnitTests() && !User::where('email', 'azka.hilmy@example.com')->exists()) {
            Artisan::call('db:seed', [
                '--class' => 'MockupContactSeeder',
                '--force' => true,
            ]);
        }
    }
}
