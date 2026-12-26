<?php

namespace App\Services;

use App\Models\IbadahSholat;
use App\Models\PreferensiSunnah;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class SunnahReminderService
{
    public function waktuSekarang(): Carbon
    {
        return Carbon::now(config('sunnah.timezone', 'Asia/Jakarta'));
    }

    public function pilihan(User $user): Builder
    {
        return PreferensiSunnah::query()->where('user_id', $user->id)
            ->where('is_aktif', true)
            ->whereHas('jenisIbadah', function ($q) use ($user) {
                $q->where('kategori', 'sunnah')->where(function ($owner) use ($user) {
                    $owner->whereNull('user_id')->orWhere('user_id', $user->id);
                });
            });
    }

    public function catatanHariIni(User $user): array
    {
        return IbadahSholat::where('user_id', $user->id)
            ->whereDate('tanggal', $this->waktuSekarang()->toDateString())
            ->where('status', 'selesai')->get()->keyBy('jenis_ibadah_id')->all();
    }

    public function ringkasan(User $user): array
    {
        $now = $this->waktuSekarang();
        $catatan = $this->catatanHariIni($user);
        $pilihan = $this->pilihan($user)->with('jenisIbadah')->get();
        $selesai = $pilihan->filter(fn ($p) => isset($catatan[$p->jenis_ibadah_id]))->count();
        $next = $user->mode_libur ? null : $pilihan
            ->filter(fn ($p) => $p->reminder_aktif && $p->jam_reminder
                && !isset($catatan[$p->jenis_ibadah_id])
                && substr((string) $p->jam_reminder, 0, 5) >= $now->format('H:i'))
            ->sortBy('jam_reminder')->first();

        return [
            'total' => $pilihan->count(), 'selesai' => $selesai,
            'mode_libur' => (bool) $user->mode_libur,
            'tanggal' => $now->toDateString(),
            'next' => $next ? [
                'nama' => $next->jenisIbadah->nama_ibadah,
                'jam' => substr((string) $next->jam_reminder, 0, 5),
            ] : null,
        ];
    }

    public function jatuhTempo(User $user): array
    {
        if ($user->mode_libur) return [];
        $now = $this->waktuSekarang();
        $catatan = $this->catatanHariIni($user);
        return $this->pilihan($user)->with('jenisIbadah')
            ->where('reminder_aktif', true)->whereNotNull('jam_reminder')->get()
            ->filter(function ($p) use ($now, $catatan) {
                $jam = substr((string) $p->jam_reminder, 0, 5);
                $target = $now->copy()->setTimeFromTimeString($jam . ':00');
                return !isset($catatan[$p->jenis_ibadah_id])
                    && $target->lte($now) && $target->gt($now->copy()->subMinutes(5));
            })->values()->all();
    }

    public function klaim(PreferensiSunnah $p, string $channel): bool
{
    if (!$p->is_aktif || !$p->reminder_aktif || !$p->jam_reminder) {
        return false;
    }

    $now = $this->waktuSekarang();
    $tanggal = $now->toDateString();

    $jam = substr((string) $p->jam_reminder, 0, 5);

    $target = $now->copy()
        ->setTimeFromTimeString($jam . ':00');

    // Pastikan reminder sudah jatuh tempo.
    if (
        $target->gt($now) ||
        $target->lte($now->copy()->subMinutes(5))
    ) {
        return false;
    }

    // Samakan zona waktu dengan timestamp database Laravel.
    $waktuTarget = $target->copy()
        ->timezone(config('app.timezone'))
        ->format('Y-m-d H:i:s');

    $waktuKirim = $now->copy()
        ->timezone(config('app.timezone'))
        ->format('Y-m-d H:i:s');

    // Pengiriman pertama pada hari ini.
    $inserted = DB::table('sunnah_reminder_logs')
        ->insertOrIgnore([
            'preferensi_id' => $p->id,
            'tanggal' => $tanggal,
            'channel' => $channel,
            'created_at' => $waktuKirim,
        ]);

    if ($inserted === 1) {
        return true;
    }

    // Izinkan pengiriman ulang apabila jadwal baru
    // lebih akhir daripada pengiriman sebelumnya.
    $updated = DB::table('sunnah_reminder_logs')
        ->where('preferensi_id', $p->id)
        ->where('tanggal', $tanggal)
        ->where('channel', $channel)
        ->where('created_at', '<', $waktuTarget)
        ->update([
            'created_at' => $waktuKirim,
        ]);

    return $updated === 1;
}
}
