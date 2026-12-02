<?php

namespace Tests\Feature;

use App\Models\Notifikasi;
use App\Models\Streak;
use App\Models\Pertemanan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SharedStreakControllerTest extends TestCase
{
    use DatabaseTransactions;

    private function createSocialNotification(
        User $sender,
        User $receiver,
        int $streakId,
        bool $read = false
    ): Notifikasi {
        return Notifikasi::create([
            'pengirim_id' => $sender->id,
            'penerima_id' => $receiver->id,
            'streak_id' => $streakId,
            'jenis' => 'sosial',
            'isi_pesan' => 'Pengingat salat',
            'waktu_kirim' => now(),
            'status_baca' => $read,
        ]);
    }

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

    private function createUsers(): array
    {
        $user = User::factory()->create([
            'gender' => 'L',
        ]);

        $friend = User::factory()->create([
            'gender' => 'L',
        ]);

        return [$user, $friend];
    }

    private function createAcceptedFriendship(
        User $user,
        User $friend
    ): Pertemanan {
        $pengguna1Id = min($user->id, $friend->id);
        $pengguna2Id = max($user->id, $friend->id);

        return Pertemanan::create([
            'pengguna1_id' => $pengguna1Id,
            'pengguna2_id' => $pengguna2Id,
            'pengirim_id' => $user->id,
            'status' => 'diterima',
            'tanggal_pertemanan' => '2026-12-01',
        ]);
    }

    public function test_guest_cannot_open_shared_streak(): void
    {
        [, $friend] = $this->createUsers();

        $response = $this->get(
            route('teman.streak', $friend->id)
        );

        $response->assertRedirect('/');
    }

    public function test_user_cannot_open_shared_streak_with_self(): void
    {
        [$user] = $this->createUsers();

        $response = $this->actingAs($user)->get(
            route('teman.streak', $user->id)
        );

        $response->assertForbidden();
    }

    public function test_user_cannot_open_shared_streak_with_non_friend(): void
    {
        [$user, $friend] = $this->createUsers();

        $response = $this->actingAs($user)->get(
            route('teman.streak', $friend->id)
        );

        $response->assertForbidden();
    }

    public function test_accepted_friend_can_open_shared_streak_page(): void
    {
        [$user, $friend] = $this->createUsers();

        $this->createAcceptedFriendship($user, $friend);

        $response = $this->actingAs($user)->get(
            route('teman.streak', $friend->id)
        );

        $response->assertOk();

        $response->assertViewIs('teman.streak-bersama');

        $response->assertViewHas('teman', function ($teman) use ($friend) {
            return $teman->id === $friend->id;
        });

        $response->assertViewHas('streak');
        $response->assertViewHas('templates');
        $response->assertViewHas('pesan');
        $response->assertViewHas('kamuSudahMengirim', false);
        $response->assertViewHas('temanSudahMengirim', false);
    }


    public function test_user_can_send_valid_reminder_to_accepted_friend(): void
    {
        [$user, $friend] = $this->createUsers();

        $this->createAcceptedFriendship($user, $friend);

        $response = $this->actingAs($user)
            ->from(route('teman.streak', $friend->id))
            ->post(route('teman.streak.pengingat', $friend->id), [
                'template' => 'subuh',
            ]);

        $response->assertRedirect(
            route('teman.streak', $friend->id)
        );

        $response->assertSessionHas(
            'success',
            'Pengingat berhasil dikirim.'
        );

        $this->assertDatabaseHas('notifikasi', [
            'pengirim_id' => $user->id,
            'penerima_id' => $friend->id,
            'jenis' => 'sosial',
            'isi_pesan' => 'Jangan lupa menunaikan salat Subuh, ya!',
            'status_baca' => false,
        ]);
    }

    public function test_sent_reminder_is_attached_to_shared_streak(): void
    {
        [$user, $friend] = $this->createUsers();

        $this->createAcceptedFriendship($user, $friend);

        $this->actingAs($user)
            ->from(route('teman.streak', $friend->id))
            ->post(route('teman.streak.pengingat', $friend->id), [
                'template' => 'dzuhur',
            ]);

        $notification = \App\Models\Notifikasi::query()
            ->where('pengirim_id', $user->id)
            ->where('penerima_id', $friend->id)
            ->where('jenis', 'sosial')
            ->latest('id')
            ->first();

        $this->assertNotNull($notification);
        $this->assertNotNull($notification->streak_id);

        $this->assertDatabaseHas('streak', [
            'id' => $notification->streak_id,
            'tipe' => 'bersama',
        ]);
    }

    public function test_invalid_reminder_template_is_rejected(): void
    {
        [$user, $friend] = $this->createUsers();

        $this->createAcceptedFriendship($user, $friend);

        $response = $this->actingAs($user)->post(
            route('teman.streak.pengingat', $friend->id),
            ['template' => 'pesan-bebas']
        );

        $response->assertSessionHasErrors('template');

        $this->assertDatabaseMissing('notifikasi', [
            'pengirim_id' => $user->id,
            'penerima_id' => $friend->id,
            'isi_pesan' => 'pesan-bebas',
        ]);
    }

    public function test_guest_cannot_send_reminder(): void
    {
        [, $friend] = $this->createUsers();

        $response = $this->post(
            route('teman.streak.pengingat', $friend->id),
            ['template' => 'subuh']
        );

        $response->assertRedirect('/');
    }


    public function test_guest_cannot_access_shared_streak_status(): void
    {
        [, $friend] = $this->createUsers();

        $response = $this->get(
            route('api.teman.streak', $friend->id)
        );

        $response->assertRedirect('/');
    }

    public function test_accepted_friend_can_get_shared_streak_status_as_json(): void
    {
        [$user, $friend] = $this->createUsers();

        $this->createAcceptedFriendship($user, $friend);

        $response = $this->actingAs($user)->get(
            route('api.teman.streak', $friend->id)
        );

        $response->assertOk();

        $response->assertJsonStructure([
            'aktif',
            'jumlah_hari',
            'progres_aktivasi',
            'tanggal_mulai',
            'tgl_terakhir_aktif',
            'streak_id',
            'anggota',
        ]);

        $response->assertJson([
            'aktif' => false,
            'jumlah_hari' => 0,
            'progres_aktivasi' => 0,
            'anggota' => [$user->id, $friend->id],
        ]);
    }

    public function test_opening_shared_streak_marks_incoming_notifications_as_read(): void
    {
        [$user, $friend] = $this->createUsers();

        $this->createAcceptedFriendship($user, $friend);

        // Membuka halaman pertama kali untuk membuat streak.
        $response = $this->actingAs($user)->get(
            route('teman.streak', $friend->id)
        );

        $response->assertOk();

        $streak = $response->viewData('streak');

        $streakId = $streak['streak_id'];

        // Teman mengirim pengingat kepada pengguna.
        $incoming = $this->createSocialNotification(
            $friend,
            $user,
            $streakId
        );

        // Pengguna juga mengirim pengingat kepada teman.
        $outgoing = $this->createSocialNotification(
            $user,
            $friend,
            $streakId
        );

        // Membuka kembali halaman streak.
        $this->actingAs($user)->get(
            route('teman.streak', $friend->id)
        )->assertOk();

        $this->assertDatabaseHas('notifikasi', [
            'id' => $incoming->id,
            'status_baca' => true,
        ]);

        $this->assertDatabaseHas('notifikasi', [
            'id' => $outgoing->id,
            'status_baca' => false,
        ]);
    }


    public function test_opening_shared_streak_does_not_mark_other_streak_notifications_as_read(): void
    {
        [$user, $friend] = $this->createUsers();

        $this->createAcceptedFriendship($user, $friend);

        // Membuat streak utama melalui controller.
        $response = $this->actingAs($user)->get(
            route('teman.streak', $friend->id)
        );

        $response->assertOk();

        $mainStreak = $response->viewData('streak');

        // Membuat teman ketiga untuk pasangan yang berbeda.
        $otherFriend = User::factory()->create([
            'gender' => 'L',
        ]);

        $this->createAcceptedFriendship($user, $otherFriend);

        // Membuat streak bersama untuk pasangan yang berbeda.
        $otherStreak = Streak::create([
            'tipe' => 'bersama',
            'jumlah_hari' => 0,
            'tanggal_mulai' => null,
            'tgl_terakhir_aktif' => null,
        ]);

        $otherStreak->anggota()->attach([
            $user->id,
            $otherFriend->id,
        ]);

        // Membuat notifikasi pada streak lain.
        $otherNotification = $this->createSocialNotification(
            $otherFriend,
            $user,
            $otherStreak->id
        );

        // Membuka kembali streak utama.
        $this->actingAs($user)->get(
            route('teman.streak', $friend->id)
        )->assertOk();

        // Notifikasi dari streak lain harus tetap belum dibaca.
        $this->assertDatabaseHas('notifikasi', [
            'id' => $otherNotification->id,
            'streak_id' => $otherStreak->id,
            'status_baca' => false,
        ]);

        $this->assertDatabaseMissing('notifikasi', [
            'id' => $otherNotification->id,
            'streak_id' => $mainStreak['streak_id'],
            'status_baca' => true,
        ]);
    }
}
