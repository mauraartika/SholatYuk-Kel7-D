<?php

namespace Tests\Feature;

use App\Models\JenisIbadah;
use App\Models\ModeLiburPeriod;
use App\Models\Streak;
use App\Models\User;
use App\Services\StreakService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StreakServiceTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function freezeToday(): void
    {
        Carbon::setTestNow('2026-12-02 12:00:00');
    }

    private function createUser(): User
    {
        return User::factory()->create([
            'gender' => 'P',
            'mode_libur' => false,
            'tgl_mulai_libur' => null,
        ]);
    }

    private function completeFivePrayers(
        User $user,
        string $date
    ): void {
        $jenisSholat = JenisIbadah::query()
            ->whereNull('user_id')
            ->where('kategori', 'wajib')
            ->pluck('id');

        $this->assertCount(
            5,
            $jenisSholat,
            'Database harus memiliki tepat lima jenis sholat wajib.'
        );

        $now = now();

        $rows = $jenisSholat->map(function ($id) use ($user, $date, $now) {
            return [
                'user_id' => $user->id,
                'jenis_ibadah_id' => $id,
                'tanggal' => $date,
                'status' => 'selesai',
                'created_at' => $now,
                'updated_at' => $now,
            ];
        })->all();

        DB::table('ibadah_sholat')->insert($rows);
    }

    private function createModeLibur(
        User $user,
        string $start,
        ?string $end = null
    ): ModeLiburPeriod {
        return $user->modeLiburPeriods()->create([
            'tanggal_mulai' => $start,
            'tanggal_selesai' => $end,
        ]);
    }

    private function createExistingStreak(
        User $user,
        int $jumlahHari
    ): Streak {
        $streak = Streak::create([
            'tipe' => 'pribadi',
            'jumlah_hari' => $jumlahHari,
            'tanggal_mulai' => '2026-11-29',
            'tgl_terakhir_aktif' => '2026-12-01',
        ]);

        $streak->anggota()->attach($user->id);

        return $streak;
    }

    public function test_mode_libur_start_date_counts_when_all_five_prayers_are_completed(): void
    {
        $this->freezeToday();

        $user = $this->createUser();

        $this->createModeLibur($user, '2026-12-02');

        $this->completeFivePrayers($user, '2026-12-02');

        $result = app(StreakService::class)->sync($user);

        $this->assertSame(1, $result['jumlah_hari']);
        $this->assertSame('2026-12-02', $result['tanggal_mulai']);
        $this->assertSame('2026-12-02', $result['tgl_terakhir_aktif']);
        $this->assertFalse($result['aktif']);

        $this->assertDatabaseHas('streak', [
            'tipe' => 'pribadi',
            'jumlah_hari' => 1,
            'tanggal_mulai' => '2026-12-02',
            'tgl_terakhir_aktif' => '2026-12-02',
        ]);

        $streak = Streak::where('tipe', 'pribadi')
            ->where('jumlah_hari', 1)
            ->firstOrFail();

        $this->assertDatabaseHas('streak_anggota', [
            'streak_id' => $streak->id,
            'user_id' => $user->id,
        ]);
    }

    public function test_mode_libur_start_date_is_skipped_when_five_prayers_are_not_completed(): void
    {
        $this->freezeToday();

        $user = $this->createUser();

        $this->createModeLibur($user, '2026-12-02');

        $result = app(StreakService::class)->sync($user);

        $this->assertSame(0, $result['jumlah_hari']);
        $this->assertNull($result['tanggal_mulai']);
        $this->assertNull($result['tgl_terakhir_aktif']);
        $this->assertFalse($result['aktif']);
    }

    public function test_ongoing_mode_libur_preserves_previous_streak(): void
    {
        $this->freezeToday();

        $user = $this->createUser();

        $this->createModeLibur($user, '2026-11-30');

        $this->completeFivePrayers($user, '2026-11-29');
        $this->completeFivePrayers($user, '2026-11-30');

        $result = app(StreakService::class)->sync($user);

        $this->assertSame(2, $result['jumlah_hari']);
        $this->assertSame('2026-11-29', $result['tanggal_mulai']);
        $this->assertSame('2026-11-30', $result['tgl_terakhir_aktif']);
    }

    public function test_last_day_of_mode_libur_does_not_add_to_streak(): void
    {
        $this->freezeToday();

        $user = $this->createUser();

        $this->createModeLibur(
            $user,
            '2026-11-30',
            '2026-12-02'
        );

        $this->completeFivePrayers($user, '2026-11-29');
        $this->completeFivePrayers($user, '2026-11-30');

        $result = app(StreakService::class)->sync($user);

        $this->assertSame(2, $result['jumlah_hari']);
        $this->assertSame('2026-11-29', $result['tanggal_mulai']);
        $this->assertSame('2026-11-30', $result['tgl_terakhir_aktif']);
    }

    public function test_first_active_day_after_mode_libur_increases_streak(): void
    {
        $this->freezeToday();

        $user = $this->createUser();

        $this->createModeLibur(
            $user,
            '2026-12-01',
            '2026-12-01'
        );

        $this->completeFivePrayers($user, '2026-11-30');
        $this->completeFivePrayers($user, '2026-12-01');
        $this->completeFivePrayers($user, '2026-12-02');

        $result = app(StreakService::class)->sync($user);

        $this->assertSame(3, $result['jumlah_hari']);
        $this->assertSame('2026-11-30', $result['tanggal_mulai']);
        $this->assertSame('2026-12-02', $result['tgl_terakhir_aktif']);
        $this->assertTrue($result['aktif']);
    }

    public function test_first_active_day_after_mode_libur_resets_streak_when_five_prayers_are_not_completed(): void
    {
        $this->freezeToday();

        $user = $this->createUser();

        $this->createModeLibur(
            $user,
            '2026-12-01',
            '2026-12-01'
        );

        $streak = $this->createExistingStreak($user, 5);

        $result = app(StreakService::class)->sync($user);

        $this->assertSame(0, $result['jumlah_hari']);
        $this->assertNull($result['tanggal_mulai']);
        $this->assertNull($result['tgl_terakhir_aktif']);
        $this->assertFalse($result['aktif']);

        $this->assertDatabaseHas('streak', [
            'id' => $streak->id,
            'jumlah_hari' => 0,
            'tanggal_mulai' => null,
            'tgl_terakhir_aktif' => null,
        ]);

        $this->assertDatabaseHas('streak_anggota', [
            'streak_id' => $streak->id,
            'user_id' => $user->id,
        ]);
    }
}
