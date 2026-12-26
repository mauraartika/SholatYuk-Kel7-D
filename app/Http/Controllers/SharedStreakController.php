<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use App\Models\Pertemanan;
use App\Models\User;
use App\Services\SharedStreakService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SharedStreakController extends Controller
{
    /**
     * Template pengingat yang diperbolehkan.
     * Pengguna hanya mengirimkan kunci template,
     * bukan teks bebas.
     */
    private const REMINDER_TEMPLATES = [
        'subuh' => 'Jangan lupa menunaikan salat Subuh, ya!',
        'dzuhur' => 'Sudah masuk waktu salat Dzuhur. Yuk, tunaikan salat!',
        'ashar' => 'Jangan lupa salat Ashar hari ini, ya!',
        'maghrib' => 'Waktu Maghrib sudah tiba. Yuk, salat!',
        'isya' => 'Jangan lupa menunaikan salat Isya!',
        'semangat' => 'Semangat menjaga ibadah hari ini. Jangan lupa salat!',
    ];

    /**
     * Memastikan pengguna yang dituju adalah teman
     * yang sudah menerima permintaan pertemanan.
     */
    private function getAcceptedFriend(int $friendId): User
    {
        $user = Auth::user();

        abort_if(
            $user->id === $friendId,
            403,
            'Tidak dapat membuka streak bersama dengan akun sendiri.'
        );

        $pengguna1Id = min((int) $user->id, $friendId);
        $pengguna2Id = max((int) $user->id, $friendId);

        $isFriend = Pertemanan::query()
            ->where('pengguna1_id', $pengguna1Id)
            ->where('pengguna2_id', $pengguna2Id)
            ->where('status', 'diterima')
            ->exists();

        abort_unless(
            $isFriend,
            403,
            'Pengguna tersebut belum menjadi teman Anda.'
        );

        return User::findOrFail($friendId);
    }

    /**
     * Membuka ruang streak bersama.
     * Record dibuat ketika ruang pertama kali dibuka.
     */

    public function show(
        int $id,
        SharedStreakService $sharedStreakService
    ) {
        $user = Auth::user();
        $friend = $this->getAcceptedFriend($id);

        $streak = $sharedStreakService->sync(
            $user,
            $friend
        );

        Notifikasi::query()
            ->where('streak_id', $streak['streak_id'])
            ->where('jenis', 'sosial')
            ->where('pengirim_id', $friend->id)
            ->where('penerima_id', $user->id)
            ->where('status_baca', false)
            ->update(['status_baca' => true]);

        // Ambil pesan percakapan untuk streak bersama ini.
        $queryPesan = Notifikasi::query()
            ->where('streak_id', $streak['streak_id'])
            ->where('jenis', 'sosial')
            ->where(function ($query) use ($user, $friend) {
                $query->where(function ($subQuery) use ($user, $friend) {
                    $subQuery->where('pengirim_id', $user->id)
                        ->where('penerima_id', $friend->id);
                })->orWhere(function ($subQuery) use ($user, $friend) {
                    $subQuery->where('pengirim_id', $friend->id)
                        ->where('penerima_id', $user->id);
                });
            });

        // Riwayat pesan ditampilkan dari yang paling lama.
        $pesan = (clone $queryPesan)
            ->with('pengirim:id,name')
            ->orderBy('waktu_kirim')
            ->orderBy('id')
            ->get();

        // Periksa aktivitas kedua anggota pada hari ini.
        $hariIni = now(config('app.timezone'))->toDateString();

        $pengirimHariIni = (clone $queryPesan)
            ->whereDate('waktu_kirim', $hariIni)
            ->distinct()
            ->pluck('pengirim_id')
            ->map(fn($id) => (int) $id);

        return view('teman.streak-bersama', [
            'teman' => $friend,
            'streak' => $streak,
            'templates' => self::REMINDER_TEMPLATES,
            'pesan' => $pesan,
            'kamuSudahMengirim' => $pengirimHariIni->contains((int) $user->id),
            'temanSudahMengirim' => $pengirimHariIni->contains((int) $friend->id),
        ]);
    }


    /**
     * Mengirim pengingat kepada teman.
     */
    public function sendReminder(
        Request $request,
        int $id,
        SharedStreakService $sharedStreakService
    ) {
        $request->validate([
            'template' => [
                'required',
                'string',
                'in:' . implode(',', array_keys(self::REMINDER_TEMPLATES)),
            ],
        ]);

        $user = Auth::user();
        $friend = $this->getAcceptedFriend($id);

        $message = self::REMINDER_TEMPLATES[$request->input('template')];

        $result = DB::transaction(function () use (
            $user,
            $friend,
            $message,
            $sharedStreakService
        ) {
            // Pastikan ruang streak sudah tersedia.
            $streak = $sharedStreakService->sync(
                $user,
                $friend
            );

            // Simpan notifikasi pengingat sosial.
            Notifikasi::create([
                'pengirim_id' => $user->id,
                'penerima_id' => $friend->id,
                'streak_id' => $streak['streak_id'],
                'jenis' => 'sosial',
                'isi_pesan' => $message,
                'waktu_kirim' => now(),
                'status_baca' => false,
            ]);

            // Hitung ulang setelah pengingat tersimpan.
            return $sharedStreakService->sync(
                $user,
                $friend
            );
        });

        return back()->with(
            'success',
            'Pengingat berhasil dikirim.'
        )->with('streak', $result);
    }

    public function status(
        int $id,
        SharedStreakService $sharedStreakService
    ) {
        $friend = $this->getAcceptedFriend($id);

        $streak = $sharedStreakService->sync(
            Auth::user(),
            $friend
        );

        return response()->json($streak);
    }

    public function pollMessages(
        Request $request,
        int $id,
        SharedStreakService $sharedStreakService
    ) {
        $request->validate([
            'after_id' => ['nullable', 'integer', 'min:0'],
        ]);

        $user = Auth::user();
        $friend = $this->getAcceptedFriend($id);
        $afterId = (int) $request->query('after_id', 0);

        $streak = $sharedStreakService->sync($user, $friend);

        // Karena ruang percakapan sedang dibuka, tandai pesan masuk
        // dari teman ini sebagai sudah dibaca agar badge tetap akurat.
        Notifikasi::query()
            ->where('streak_id', $streak['streak_id'])
            ->where('jenis', 'sosial')
            ->where('pengirim_id', $friend->id)
            ->where('penerima_id', $user->id)
            ->where('status_baca', false)
            ->update(['status_baca' => true]);

        $queryPesan = Notifikasi::query()
            ->where('streak_id', $streak['streak_id'])
            ->where('jenis', 'sosial')
            ->where(function ($query) use ($user, $friend) {
                $query->where(function ($subQuery) use ($user, $friend) {
                    $subQuery->where('pengirim_id', $user->id)
                        ->where('penerima_id', $friend->id);
                })->orWhere(function ($subQuery) use ($user, $friend) {
                    $subQuery->where('pengirim_id', $friend->id)
                        ->where('penerima_id', $user->id);
                });
            });

        $newMessages = (clone $queryPesan)
            ->where('id', '>', $afterId)
            ->with('pengirim:id,name')
            ->orderBy('waktu_kirim')
            ->orderBy('id')
            ->get();

        $hariIni = now(config('app.timezone'))->toDateString();

        $pengirimHariIni = (clone $queryPesan)
            ->whereDate('waktu_kirim', $hariIni)
            ->distinct()
            ->pluck('pengirim_id')
            ->map(fn($senderId) => (int) $senderId);

        return response()->json([
            'messages' => $newMessages->map(function ($item) use ($user, $friend) {
                $isMine = (int) $item->pengirim_id === (int) $user->id;

                return [
                    'id' => (int) $item->id,
                    'is_mine' => $isMine,
                    'sender_name' => $item->pengirim->name ?? $friend->name,
                    'message' => $item->isi_pesan,
                    'formatted_time' => $item->waktu_kirim
                        ? $item->waktu_kirim->timezone(config('app.timezone'))->format('d M Y, H:i') . ' WIB'
                        : '',
                ];
            })->values(),
            'streak' => $streak,
            'kamu_sudah_mengirim' => $pengirimHariIni->contains((int) $user->id),
            'teman_sudah_mengirim' => $pengirimHariIni->contains((int) $friend->id),
        ]);
    }

    public function pollFriendNotifications(Request $request)
    {
        $afterId = $request->query('after_id');
        $afterRequestId = $request->query('after_request_id');
        $afterSocialId = $request->query('after_social_id');

        if ($afterId !== null) {
            $request->validate(['after_id' => ['required', 'integer', 'min:0']]);
            $afterId = (int) $afterId;
        }

        if ($afterRequestId !== null) {
            $request->validate(['after_request_id' => ['required', 'integer', 'min:0']]);
            $afterRequestId = (int) $afterRequestId;
        }

        if ($afterSocialId !== null) {
            $request->validate(['after_social_id' => ['required', 'integer', 'min:0']]);
            $afterSocialId = (int) $afterSocialId;
        }

        $userId = Auth::id();

        // 1. Notifikasi pengingat sholat sosial
        $query = Notifikasi::query()
            ->where('penerima_id', $userId)
            ->where('jenis', 'sosial')
            ->whereNotNull('streak_id');

        $unreadCounts = (clone $query)
            ->where('status_baca', false)
            ->select('pengirim_id', DB::raw('COUNT(*) as total'))
            ->groupBy('pengirim_id')
            ->pluck('total', 'pengirim_id')
            ->map(fn($total) => (int) $total);

        $maxNotificationId = (int) ((clone $query)->max('id') ?? 0);

        if ($afterId === null) {
            $latestId = $maxNotificationId;
            $notifications = collect();
        } else {
            $notifications = (clone $query)
                ->where('id', '>', $afterId)
                ->where('status_baca', false)
                ->with('pengirim:id,name')
                ->orderBy('id')
                ->limit(20)
                ->get();

            $latestId = max($afterId, $maxNotificationId);
        }

        // 2. Permintaan pertemanan masuk (status pending)
        $friendRequestQuery = Pertemanan::query()
            ->where('status', 'pending')
            ->where(function ($q) use ($userId) {
                $q->where('pengguna1_id', $userId)
                    ->orWhere('pengguna2_id', $userId);
            })
            ->where('pengirim_id', '!=', $userId);

        $pendingRequestCount = (clone $friendRequestQuery)->count();
        $maxRequestId = (int) ((clone $friendRequestQuery)->max('id') ?? 0);

        if ($afterRequestId === null) {
            $latestRequestId = $maxRequestId;
            $friendRequests = collect();
        } else {
            $friendRequests = (clone $friendRequestQuery)
                ->where('id', '>', $afterRequestId)
                ->with('pengirim:id,name')
                ->orderBy('id')
                ->limit(20)
                ->get();

            $latestRequestId = max($afterRequestId, $maxRequestId);
        }

        // 3. Info pertemanan (misalnya permintaan ditolak, streak_id = null)
        $socialInfoQuery = Notifikasi::query()
            ->where('penerima_id', $userId)
            ->where('jenis', 'sosial')
            ->whereNull('streak_id');

        $maxSocialInfoId = (int) ((clone $socialInfoQuery)->max('id') ?? 0);

        if ($afterSocialId === null) {
            $latestSocialId = $maxSocialInfoId;
            $socialInfos = collect();
        } else {
            $socialInfos = (clone $socialInfoQuery)
                ->where('id', '>', $afterSocialId)
                ->where('status_baca', false)
                ->with('pengirim:id,name')
                ->orderBy('id')
                ->limit(20)
                ->get();

            $latestSocialId = max($afterSocialId, $maxSocialInfoId);
        }

        return response()->json([
            'latest_id' => $latestId,
            'latest_request_id' => $latestRequestId,
            'latest_social_id' => $latestSocialId,
            'notifications' => $notifications->map(function ($notification) {
                return [
                    'id' => (int) $notification->id,
                    'sender_id' => (int) $notification->pengirim_id,
                    'sender_name' => $notification->pengirim->name ?? 'Teman',
                    'message' => $notification->isi_pesan,
                    'sent_at' => $notification->waktu_kirim,
                ];
            })->values(),
            'friend_requests' => $friendRequests->map(function ($req) {
                return [
                    'id' => (int) $req->id,
                    'sender_id' => (int) $req->pengirim_id,
                    'sender_name' => $req->pengirim->name ?? 'Pengguna SholatYuk',
                    'message' => 'Mengirim permintaan pertemanan kepada kamu.',
                    'sent_at' => $req->created_at,
                ];
            })->values(),
            'social_infos' => $socialInfos->map(function ($info) {
                return [
                    'id' => (int) $info->id,
                    'sender_id' => (int) $info->pengirim_id,
                    'sender_name' => $info->pengirim->name ?? 'Pengguna SholatYuk',
                    'message' => 'Menolak permintaan pertemananmu.',
                    'sent_at' => $info->waktu_kirim,
                ];
            })->values(),
            'unread_counts' => $unreadCounts,
            'pending_request_count' => $pendingRequestCount,
        ]);
    }

    public function unreadFriendNotifications()
    {
        $userId = Auth::id();

        $unreadReminderCount = Notifikasi::query()
            ->where('penerima_id', $userId)
            ->where('jenis', 'sosial')
            ->whereNotNull('streak_id')
            ->where('status_baca', false)
            ->count();

        $unreadSocialInfoCount = Notifikasi::query()
            ->where('penerima_id', $userId)
            ->where('jenis', 'sosial')
            ->whereNull('streak_id')
            ->where('status_baca', false)
            ->count();

        $pendingRequestCount = Pertemanan::query()
            ->where('status', 'pending')
            ->where(function ($query) use ($userId) {
                $query->where('pengguna1_id', $userId)
                    ->orWhere('pengguna2_id', $userId);
            })
            ->where('pengirim_id', '!=', $userId)
            ->count();

        return response()->json([
            'unread_count' => $unreadReminderCount + $unreadSocialInfoCount + $pendingRequestCount,
            'unread_reminder_count' => $unreadReminderCount,
            'unread_social_info_count' => $unreadSocialInfoCount,
            'pending_request_count' => $pendingRequestCount,
        ]);
    }

    public function markSocialInfoRead()
    {
        Notifikasi::query()
            ->where('penerima_id', Auth::id())
            ->where('jenis', 'sosial')
            ->whereNull('streak_id')
            ->where('status_baca', false)
            ->update(['status_baca' => true]);

        return response()->json(['status' => 'ok']);
    }
}
