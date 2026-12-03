<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\JenisIbadah;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;
use Illuminate\Support\Facades\DB;
use App\Models\IbadahSholat;

class IbadahControllerTest extends TestCase
{
    use DatabaseTransactions;

    public function test_authenticated_user_can_store_prayer_with_correct_date_format(): void
    {
        $user = User::factory()->create([
            'gender' => 'L',
        ]);

        $jenisSholat = JenisIbadah::where('nama_ibadah', 'Subuh')
            ->whereNull('user_id')
            ->firstOrFail();

        $tanggal = now()->toDateString();

        $response = $this->actingAs($user)->postJson('/api/ibadah', [
            'jenis_ibadah_id' => $jenisSholat->id,
            'tanggal' => $tanggal,
            'status' => 'belum',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.tanggal', $tanggal)
            ->assertJsonPath('data.status', 'belum');

        $this->assertTrue(
            DB::table('ibadah_sholat')
                ->where('user_id', $user->id)
                ->where('jenis_ibadah_id', $jenisSholat->id)
                ->whereDate('tanggal', $tanggal)
                ->where('status', 'belum')
                ->exists()
        );
    }

    public function test_authenticated_user_can_get_prayer_history_with_correct_date_format(): void
    {
        $user = User::factory()->create([
            'gender' => 'L',
        ]);

        $userLain = User::factory()->create([
            'gender' => 'L',
        ]);

        $jenisSholat = JenisIbadah::where('nama_ibadah', 'Subuh')
            ->whereNull('user_id')
            ->firstOrFail();

        $tanggalLama = now()->subDays(2)->toDateString();
        $tanggalTerbaru = now()->subDay()->toDateString();

        IbadahSholat::create([
            'user_id' => $user->id,
            'jenis_ibadah_id' => $jenisSholat->id,
            'tanggal' => $tanggalLama,
            'status' => 'selesai',
        ]);

        IbadahSholat::create([
            'user_id' => $user->id,
            'jenis_ibadah_id' => $jenisSholat->id,
            'tanggal' => $tanggalTerbaru,
            'status' => 'selesai',
        ]);

        // Catatan pengguna lain tidak boleh muncul dalam riwayat pengguna ini.
        IbadahSholat::create([
            'user_id' => $userLain->id,
            'jenis_ibadah_id' => $jenisSholat->id,
            'tanggal' => $tanggalTerbaru,
            'status' => 'selesai',
        ]);

        $response = $this->actingAs($user)->getJson('/api/ibadah');

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.tanggal', $tanggalTerbaru)
            ->assertJsonPath('data.1.tanggal', $tanggalLama)
            ->assertJsonPath('data.0.jenis_ibadah.nama_ibadah', 'Subuh');
    }


    public function test_guest_cannot_access_prayer_history(): void
    {
        $response = $this->getJson('/api/ibadah');

        $response->assertUnauthorized();
    }

    public function test_guest_cannot_store_prayer(): void
    {
        $jenisSholat = JenisIbadah::where('nama_ibadah', 'Subuh')
            ->whereNull('user_id')
            ->firstOrFail();

        $response = $this->postJson('/api/ibadah', [
            'jenis_ibadah_id' => $jenisSholat->id,
            'tanggal' => now()->toDateString(),
            'status' => 'selesai',
        ]);

        $response->assertUnauthorized();
    }

    public function test_user_cannot_store_prayer_with_future_date(): void
    {
        $user = User::factory()->create([
            'gender' => 'L',
        ]);

        $jenisSholat = JenisIbadah::where('nama_ibadah', 'Subuh')
            ->whereNull('user_id')
            ->firstOrFail();

        $tanggalBesok = now()->addDay()->toDateString();

        $response = $this->actingAs($user)->postJson('/api/ibadah', [
            'jenis_ibadah_id' => $jenisSholat->id,
            'tanggal' => $tanggalBesok,
            'status' => 'selesai',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['tanggal']);
    }

    public function test_user_cannot_store_prayer_with_invalid_status(): void
    {
        $user = User::factory()->create([
            'gender' => 'L',
        ]);

        $jenisSholat = JenisIbadah::where('nama_ibadah', 'Subuh')
            ->whereNull('user_id')
            ->firstOrFail();

        $response = $this->actingAs($user)->postJson('/api/ibadah', [
            'jenis_ibadah_id' => $jenisSholat->id,
            'tanggal' => now()->toDateString(),
            'status' => 'tidak_valid',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);
    }

    public function test_user_cannot_store_prayer_using_another_users_custom_prayer_type(): void
    {
        $userA = User::factory()->create([
            'gender' => 'L',
        ]);

        $userB = User::factory()->create([
            'gender' => 'L',
        ]);

        $jenisIbadahMilikA = JenisIbadah::create([
            'user_id' => $userA->id,
            'nama_ibadah' => 'Sholat Khusus Pengguna A',
            'kategori' => 'sunnah',
        ]);

        $response = $this->actingAs($userB)->postJson('/api/ibadah', [
            'jenis_ibadah_id' => $jenisIbadahMilikA->id,
            'tanggal' => now()->toDateString(),
            'status' => 'selesai',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['jenis_ibadah_id']);
    }

    public function test_user_in_mode_libur_cannot_store_obligatory_prayer(): void
    {
        $user = User::factory()->create([
            'gender' => 'P',
            'mode_libur' => true,
        ]);

        $jenisSholatWajib = JenisIbadah::where('nama_ibadah', 'Subuh')
            ->whereNull('user_id')
            ->firstOrFail();

        $response = $this->actingAs($user)->postJson('/api/ibadah', [
            'jenis_ibadah_id' => $jenisSholatWajib->id,
            'tanggal' => now()->toDateString(),
            'status' => 'belum',
        ]);

        $response->assertForbidden()
            ->assertJson([
                'message' => 'Pencatatan sholat wajib dijeda selama Mode Libur aktif.',
            ]);
    }

    public function test_user_in_mode_libur_can_still_store_sunnah_prayer(): void
    {
        $user = User::factory()->create([
            'gender' => 'P',
            'mode_libur' => true,
        ]);

        $jenisSholatSunnah = JenisIbadah::create([
            'user_id' => null,
            'nama_ibadah' => 'Sholat Dhuha Test',
            'kategori' => 'sunnah',
        ]);

        $tanggal = now()->toDateString();

        $response = $this->actingAs($user)->postJson('/api/ibadah', [
            'jenis_ibadah_id' => $jenisSholatSunnah->id,
            'tanggal' => $tanggal,
            'status' => 'selesai',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.tanggal', $tanggal)
            ->assertJsonPath('data.jenis_ibadah.kategori', 'sunnah');
    }
}
