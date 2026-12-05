<?php

namespace Tests\Feature;

use App\Models\IbadahSholat;
use App\Models\JenisIbadah;
use App\Models\User;
use App\Services\StreakService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StatistikControllerTest extends TestCase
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

    private function createUser(string $createdAt = '2026-11-30 08:00:00'): User
    {
        return User::factory()->create([
            'gender' => 'L',
            'mode_libur' => false,
            'tgl_mulai_libur' => null,
            'created_at' => $createdAt,
        ]);
    }

    /**
     * Mengambil tepat lima jenis sholat wajib master.
     */
    private function getFiveObligatoryPrayers()
    {
        $prayers = JenisIbadah::query()
            ->whereNull('user_id')
            ->where('kategori', 'wajib')
            ->get();

        $this->assertCount(
            5,
            $prayers,
            'Database harus memiliki tepat lima jenis sholat wajib master.'
        );

        return $prayers;
    }

    /**
     * Membuat catatan lima sholat wajib dengan status selesai.
     */
    private function completeFivePrayers(User $user, string $date): void
    {
        $prayers = $this->getFiveObligatoryPrayers();
        $now = now();

        $rows = $prayers->map(function ($prayer) use ($user, $date, $now) {
            return [
                'user_id' => $user->id,
                'jenis_ibadah_id' => $prayer->id,
                'tanggal' => $date,
                'status' => 'selesai',
                'created_at' => $now,
                'updated_at' => $now,
            ];
        })->all();

        DB::table('ibadah_sholat')->insert($rows);
    }

    /**
     * Membuat satu catatan ibadah dengan status tertentu.
     */
    private function createPrayerRecord(
        User $user,
        JenisIbadah $prayer,
        string $date,
        string $status
    ): void {
        IbadahSholat::create([
            'user_id' => $user->id,
            'jenis_ibadah_id' => $prayer->id,
            'tanggal' => $date,
            'status' => $status,
        ]);
    }

    public function test_guest_cannot_access_prayer_statistics(): void
    {
        $response = $this->getJson('/api/statistik-ibadah');

        $response->assertUnauthorized();
    }

    public function test_authenticated_user_can_get_empty_statistics(): void
    {
        $user = $this->createUser('2026-12-02 08:00:00');

        $response = $this->actingAs($user)
            ->getJson('/api/statistik-ibadah');

        $response->assertOk()
            ->assertJsonPath('summary.total_sholat_wajib', 0)
            ->assertJsonPath('summary.total_sholat_sunnah', 0)
            ->assertJsonPath('summary.hari_aktif', 1)
            ->assertJsonPath('summary.target_sholat_wajib', 5)
            ->assertJsonPath('summary.persentase_konsistensi', 0)
            ->assertJsonCount(7, 'charts.harian')
            ->assertJsonCount(4, 'charts.mingguan')
            ->assertJsonCount(6, 'charts.bulanan')
            ->assertJsonStructure([
                'message',
                'summary' => [
                    'total_sholat_wajib',
                    'total_sholat_sunnah',
                    'hari_aktif',
                    'target_sholat_wajib',
                    'persentase_konsistensi',
                ],
                'streak',
                'charts' => [
                    'harian',
                    'mingguan',
                    'bulanan',
                ],
            ]);
    }

    public function test_statistics_count_only_completed_prayers(): void
    {
        $user = $this->createUser();

        $this->completeFivePrayers($user, '2026-11-30');
        $this->completeFivePrayers($user, '2026-12-01');

        $sunnah = JenisIbadah::create([
            'user_id' => null,
            'nama_ibadah' => 'Sholat Sunnah Statistik Test',
            'kategori' => 'sunnah',
        ]);

        $this->createPrayerRecord(
            $user,
            $sunnah,
            '2026-11-30',
            'selesai'
        );

        $this->createPrayerRecord(
            $user,
            $sunnah,
            '2026-12-01',
            'belum'
        );

        $this->createPrayerRecord(
            $user,
            $sunnah,
            '2026-12-02',
            'libur'
        );

        $response = $this->actingAs($user)
            ->getJson('/api/statistik-ibadah');

        $response->assertOk()
            ->assertJsonPath('summary.total_sholat_wajib', 10)
            ->assertJsonPath('summary.total_sholat_sunnah', 1)
            ->assertJsonPath('summary.hari_aktif', 3)
            ->assertJsonPath('summary.target_sholat_wajib', 15)
            ->assertJsonPath('summary.persentase_konsistensi', 66.67);
    }


    public function test_statistics_exclude_mode_libur_days_after_start_date(): void
    {
        $user = $this->createUser();

        // 30 November: hari aktif.
        $this->completeFivePrayers($user, '2026-11-30');

        // 1 Desember: tanggal mulai Mode Libur, tetap dihitung.
        $this->completeFivePrayers($user, '2026-12-01');

        // 2 Desember: hari setelah mulai Mode Libur, dikecualikan.
        // Catatan ini tidak boleh menambah total sholat wajib.
        $this->completeFivePrayers($user, '2026-12-02');

        $user->modeLiburPeriods()->create([
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2026-12-02',
        ]);

        $response = $this->actingAs($user)
            ->getJson('/api/statistik-ibadah');

        $response->assertOk()
            ->assertJsonPath('summary.total_sholat_wajib', 10)
            ->assertJsonPath('summary.hari_aktif', 2)
            ->assertJsonPath('summary.target_sholat_wajib', 10)
            ->assertJsonPath('summary.persentase_konsistensi', 100);
    }

    public function test_statistics_only_show_records_belonging_to_authenticated_user(): void
    {
        $userA = $this->createUser();
        $userB = $this->createUser();

        $this->completeFivePrayers($userA, '2026-11-30');
        $this->completeFivePrayers($userB, '2026-11-30');

        $response = $this->actingAs($userA)
            ->getJson('/api/statistik-ibadah');

        $response->assertOk()
            ->assertJsonPath('summary.total_sholat_wajib', 5)
            ->assertJsonPath('summary.hari_aktif', 3)
            ->assertJsonPath('summary.target_sholat_wajib', 15)
            ->assertJsonPath('summary.persentase_konsistensi', 33.33);
    }
}
