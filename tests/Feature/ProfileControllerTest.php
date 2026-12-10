<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ProfileControllerTest extends TestCase
{
    use DatabaseTransactions;

    public function test_male_user_cannot_activate_mode_libur(): void
    {
        $user = User::factory()->create([
            'gender' => 'L',
            'mode_libur' => false,
            'tgl_mulai_libur' => null,
            'dnd' => false,
            'notif_adzan_aktif' => true,
            'notif_dalil_aktif' => true,
        ]);

        $response = $this->actingAs($user)
            ->put('/profile/update-preferences', [
                'mode_libur' => true,
                'dnd' => false,
                'notif_adzan_aktif' => true,
                'notif_dalil_aktif' => true,
            ]);

        $response->assertRedirect()->assertSessionHas('error');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'gender' => 'L',
            'mode_libur' => false,
            'tgl_mulai_libur' => null,
        ]);

        $this->assertDatabaseMissing('mode_libur_periods', [
            'user_id' => $user->id,
        ]);
    }


    public function test_user_can_start_a_new_mode_libur_period_without_changing_previous_period(): void
    {
        $user = User::factory()->create([
            'gender' => 'P',
            'mode_libur' => false,
            'tgl_mulai_libur' => null,
            'dnd' => false,
            'notif_adzan_aktif' => true,
            'notif_dalil_aktif' => true,
        ]);

        $periodeLama = $user->modeLiburPeriods()->create([
            'tanggal_mulai' => '2026-10-01',
            'tanggal_selesai' => '2026-10-07',
        ]);

        $response = $this->actingAs($user)
            ->put('/profile/update-preferences', [
                'mode_libur' => true,
                'dnd' => false,
                'notif_adzan_aktif' => true,
                'notif_dalil_aktif' => true,
            ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'gender' => 'P',
            'mode_libur' => true,
        ]);

        $this->assertDatabaseHas('mode_libur_periods', [
            'id' => $periodeLama->id,
            'tanggal_mulai' => '2026-10-01',
            'tanggal_selesai' => '2026-10-07',
        ]);

        $this->assertDatabaseHas('mode_libur_periods', [
            'user_id' => $user->id,
            'tanggal_selesai' => null,
        ]);
    }


    public function test_user_can_deactivate_legacy_mode_libur_without_existing_period_record(): void
    {
        $user = User::factory()->create([
            'gender' => 'P',
            'mode_libur' => true,
            'tgl_mulai_libur' => '2026-11-20',
            'dnd' => false,
            'notif_adzan_aktif' => true,
            'notif_dalil_aktif' => true,
        ]);

        $response = $this->actingAs($user)
            ->put('/profile/update-preferences', [
                'mode_libur' => false,
                'dnd' => false,
                'notif_adzan_aktif' => true,
                'notif_dalil_aktif' => true,
            ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'mode_libur' => false,
            'tgl_mulai_libur' => null,
        ]);

        $this->assertDatabaseHas('mode_libur_periods', [
            'user_id' => $user->id,
            'tanggal_mulai' => '2026-11-20',
            'tanggal_selesai' => now()->toDateString(),
        ]);
    }

    public function test_activating_dnd_disables_all_notifications(): void
    {
        $user = User::factory()->create([
            'gender' => 'L',
            'dnd' => false,
            'notif_adzan_aktif' => true,
            'notif_dalil_aktif' => true,
        ]);

        $response = $this->actingAs($user)
            ->put('/profile/update-preferences', [
                'dnd' => true,
                'notif_adzan_aktif' => true,
                'notif_dalil_aktif' => true,
            ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'dnd' => true,
            'notif_adzan_aktif' => false,
            'notif_dalil_aktif' => false,
        ]);
    }

    public function test_notifications_follow_user_preferences_when_dnd_is_disabled(): void
    {
        $user = User::factory()->create([
            'gender' => 'L',
            'dnd' => true,
            'notif_adzan_aktif' => false,
            'notif_dalil_aktif' => false,
        ]);

        $response = $this->actingAs($user)
            ->put('/profile/update-preferences', [
                'dnd' => false,
                'notif_adzan_aktif' => true,
                'notif_dalil_aktif' => false,
            ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'dnd' => false,
            'notif_adzan_aktif' => true,
            'notif_dalil_aktif' => false,
        ]);
    }
}
