<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Streak;
use App\Models\Pertemanan;
use App\Models\Notifikasi;
use App\Services\SharedStreakService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SharedStreakServiceTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-02 12:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * Membuat dua pengguna dengan gender yang sama.
     */
    private function createUsers(): array
    {
        $userA = User::factory()->create([
            'gender' => 'L',
        ]);

        $userB = User::factory()->create([
            'gender' => 'L',
        ]);

        return [$userA, $userB];
    }

    /**
     * Membuat pertemanan dengan status diterima.
     */
    private function createAcceptedFriendship(
        User $userA,
        User $userB
    ): Pertemanan {
        $pengguna1Id = min($userA->id, $userB->id);
        $pengguna2Id = max($userA->id, $userB->id);

        return Pertemanan::create([
            'pengguna1_id' => $pengguna1Id,
            'pengguna2_id' => $pengguna2Id,
            'pengirim_id' => $userA->id,
            'status' => 'diterima',
            'tanggal_pertemanan' => '2026-12-01',
        ]);
    }

    /**
     * Membuat notifikasi pengingat sosial.
     */
    private function createReminder(
        User $sender,
        User $receiver,
        Streak $streak,
        string $datetime
    ): Notifikasi {
        return Notifikasi::create([
            'pengirim_id' => $sender->id,
            'penerima_id' => $receiver->id,
            'streak_id' => $streak->id,
            'jenis' => 'sosial',
            'isi_pesan' => 'Pengingat salat',
            'waktu_kirim' => $datetime,
            'status_baca' => false,
        ]);
    }


    public function test_it_creates_shared_streak_for_accepted_friends(): void
    {
        [$userA, $userB] = $this->createUsers();

        $this->createAcceptedFriendship($userA, $userB);

        $service = app(SharedStreakService::class);

        $result = $service->sync($userA, $userB);

        // Memastikan hasil perhitungan awal.
        $this->assertFalse($result['aktif']);
        $this->assertSame(0, $result['jumlah_hari']);
        $this->assertSame(0, $result['progres_aktivasi']);

        // Memastikan streak tersimpan di database.
        $this->assertDatabaseHas('streak', [
            'id' => $result['streak_id'],
            'tipe' => 'bersama',
            'jumlah_hari' => 0,
            'tanggal_mulai' => null,
            'tgl_terakhir_aktif' => null,
        ]);

        // Memastikan kedua pengguna menjadi anggota streak.
        $this->assertDatabaseHas('streak_anggota', [
            'streak_id' => $result['streak_id'],
            'user_id' => $userA->id,
        ]);

        $this->assertDatabaseHas('streak_anggota', [
            'streak_id' => $result['streak_id'],
            'user_id' => $userB->id,
        ]);

        $sharedStreakCount = Streak::query()
            ->where('tipe', 'bersama')
            ->whereHas('anggota', function ($query) use ($userA) {
                $query->where('users.id', $userA->id);
            })
            ->whereHas('anggota', function ($query) use ($userB) {
                $query->where('users.id', $userB->id);
            })
            ->count();

        $this->assertSame(1, $sharedStreakCount);
    }

    public function test_it_rejects_shared_streak_with_self(): void
    {
        $user = User::factory()->create([
            'gender' => 'L',
        ]);

        $service = app(SharedStreakService::class);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage(
            'Streak bersama tidak dapat dibuat dengan akun sendiri.'
        );

        $service->sync($user, $user);
    }

    public function test_it_rejects_shared_streak_with_non_friend(): void
    {
        [$userA, $userB] = $this->createUsers();

        $service = app(SharedStreakService::class);

        $this->expectException(
            \Illuminate\Database\Eloquent\ModelNotFoundException::class
        );

        $service->sync($userA, $userB);
    }

    public function test_it_does_not_count_day_when_only_one_user_sends_reminder(): void
    {
        [$userA, $userB] = $this->createUsers();

        $this->createAcceptedFriendship($userA, $userB);

        $service = app(SharedStreakService::class);

        $result = $service->sync($userA, $userB);

        $streak = Streak::findOrFail($result['streak_id']);

        $this->createReminder(
            $userA,
            $userB,
            $streak,
            '2026-12-02 08:00:00'
        );

        $result = $service->sync($userA, $userB);

        $this->assertSame(0, $result['jumlah_hari']);
        $this->assertSame(0, $result['progres_aktivasi']);
        $this->assertFalse($result['aktif']);
    }

    public function test_it_counts_one_day_when_both_users_send_reminders(): void
    {
        [$userA, $userB] = $this->createUsers();

        $this->createAcceptedFriendship($userA, $userB);

        $service = app(SharedStreakService::class);

        $result = $service->sync($userA, $userB);

        $streak = Streak::findOrFail($result['streak_id']);

        $this->createReminder(
            $userA,
            $userB,
            $streak,
            '2026-12-02 08:00:00'
        );

        $this->createReminder(
            $userB,
            $userA,
            $streak,
            '2026-12-02 09:00:00'
        );

        $result = $service->sync($userA, $userB);

        $this->assertSame(1, $result['jumlah_hari']);
        $this->assertSame(1, $result['progres_aktivasi']);
        $this->assertFalse($result['aktif']);
        $this->assertSame('2026-12-02', $result['tanggal_mulai']);
        $this->assertSame('2026-12-02', $result['tgl_terakhir_aktif']);
    }

    public function test_it_counts_multiple_reminders_from_one_user_as_one_activity(): void
    {
        [$userA, $userB] = $this->createUsers();

        $this->createAcceptedFriendship($userA, $userB);

        $service = app(SharedStreakService::class);

        $result = $service->sync($userA, $userB);

        $streak = Streak::findOrFail($result['streak_id']);

        $this->createReminder(
            $userA,
            $userB,
            $streak,
            '2026-12-02 08:00:00'
        );

        $this->createReminder(
            $userA,
            $userB,
            $streak,
            '2026-12-02 09:00:00'
        );

        $this->createReminder(
            $userB,
            $userA,
            $streak,
            '2026-12-02 10:00:00'
        );

        $result = $service->sync($userA, $userB);

        $this->assertSame(1, $result['jumlah_hari']);
        $this->assertSame(1, $result['progres_aktivasi']);
        $this->assertFalse($result['aktif']);
    }


    public function test_it_activates_shared_streak_after_three_consecutive_mutual_days(): void
    {
        [$userA, $userB] = $this->createUsers();

        $this->createAcceptedFriendship($userA, $userB);

        $service = app(SharedStreakService::class);

        $result = $service->sync($userA, $userB);

        $streak = Streak::findOrFail($result['streak_id']);

        $dates = [
            '2026-11-30',
            '2026-12-01',
            '2026-12-02',
        ];

        foreach ($dates as $date) {
            $this->createReminder(
                $userA,
                $userB,
                $streak,
                $date . ' 08:00:00'
            );

            $this->createReminder(
                $userB,
                $userA,
                $streak,
                $date . ' 09:00:00'
            );
        }

        $result = $service->sync($userA, $userB);

        $this->assertTrue($result['aktif']);
        $this->assertSame(3, $result['jumlah_hari']);
        $this->assertSame(3, $result['progres_aktivasi']);

        $this->assertSame(
            '2026-11-30',
            $result['tanggal_mulai']
        );

        $this->assertSame(
            '2026-12-02',
            $result['tgl_terakhir_aktif']
        );

        $this->assertDatabaseHas('streak', [
            'id' => $streak->id,
            'tipe' => 'bersama',
            'jumlah_hari' => 3,
            'tanggal_mulai' => '2026-11-30',
            'tgl_terakhir_aktif' => '2026-12-02',
        ]);
    }


    public function test_it_resets_shared_streak_when_one_day_has_no_mutual_activity(): void
    {
        [$userA, $userB] = $this->createUsers();

        $this->createAcceptedFriendship($userA, $userB);

        $service = app(SharedStreakService::class);

        $result = $service->sync($userA, $userB);

        $streak = Streak::findOrFail($result['streak_id']);

        // Hari pertama: kedua pengguna saling mengirim.
        foreach (['2026-11-30'] as $date) {
            $this->createReminder(
                $userA,
                $userB,
                $streak,
                $date . ' 08:00:00'
            );

            $this->createReminder(
                $userB,
                $userA,
                $streak,
                $date . ' 09:00:00'
            );
        }

        // Hari kedua: hanya A mengirim.
        $this->createReminder(
            $userA,
            $userB,
            $streak,
            '2026-12-01 08:00:00'
        );

        // Hari ketiga: kedua pengguna kembali saling mengirim.
        $this->createReminder(
            $userA,
            $userB,
            $streak,
            '2026-12-02 08:00:00'
        );

        $this->createReminder(
            $userB,
            $userA,
            $streak,
            '2026-12-02 09:00:00'
        );

        $result = $service->sync($userA, $userB);

        $this->assertFalse($result['aktif']);
        $this->assertSame(1, $result['jumlah_hari']);
        $this->assertSame(1, $result['progres_aktivasi']);

        $this->assertSame(
            '2026-12-02',
            $result['tanggal_mulai']
        );

        $this->assertSame(
            '2026-12-02',
            $result['tgl_terakhir_aktif']
        );
    }

    public function test_it_reuses_same_shared_streak_when_called_from_reverse_direction(): void
    {
        [$userA, $userB] = $this->createUsers();

        $this->createAcceptedFriendship($userA, $userB);

        $service = app(SharedStreakService::class);

        $resultAB = $service->sync($userA, $userB);
        $resultBA = $service->sync($userB, $userA);

        $this->assertSame(
            $resultAB['streak_id'],
            $resultBA['streak_id']
        );

        $this->assertSame(
            1,
            Streak::query()
                ->where('tipe', 'bersama')
                ->whereHas('anggota', function ($query) use ($userA) {
                    $query->where('users.id', $userA->id);
                })
                ->whereHas('anggota', function ($query) use ($userB) {
                    $query->where('users.id', $userB->id);
                })
                ->count()
        );
    }

    public function test_it_ignores_non_social_notifications(): void
    {
        [$userA, $userB] = $this->createUsers();

        $this->createAcceptedFriendship($userA, $userB);

        $service = app(SharedStreakService::class);

        $result = $service->sync($userA, $userB);

        $streak = Streak::findOrFail($result['streak_id']);

        // Notifikasi bukan sosial dari kedua pengguna.
        Notifikasi::create([
            'pengirim_id' => $userA->id,
            'penerima_id' => $userB->id,
            'streak_id' => $streak->id,
            'jenis' => 'adzan',
            'isi_pesan' => 'Pengingat waktu sholat',
            'waktu_kirim' => '2026-12-02 08:00:00',
            'status_baca' => false,
        ]);

        Notifikasi::create([
            'pengirim_id' => $userB->id,
            'penerima_id' => $userA->id,
            'streak_id' => $streak->id,
            'jenis' => 'adzan',
            'isi_pesan' => 'Pengingat waktu sholat',
            'waktu_kirim' => '2026-12-02 09:00:00',
            'status_baca' => false,
        ]);

        $result = $service->sync($userA, $userB);

        $this->assertSame(0, $result['jumlah_hari']);
        $this->assertSame(0, $result['progres_aktivasi']);
        $this->assertFalse($result['aktif']);
    }
}
