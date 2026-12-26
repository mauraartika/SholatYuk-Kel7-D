<?php

use App\Http\Controllers\MasjidTerdekatController;
use App\Http\Controllers\ArahKiblatController;
use App\Http\Controllers\StatistikController;
use App\Http\Controllers\LeaderboardController;
use App\Http\Controllers\SharedStreakController;
use App\Services\StreakService;
use App\Http\Controllers\PertemananController;
use App\Http\Controllers\IbadahController;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\JenisIbadahController;
use App\Http\Controllers\SuaraAdzanController;
use App\Http\Controllers\SunnahPersonalController;

// Route::get('/', function () {
//     return view('home');
// });

// User Authentication

Route::get('/register', function () {
    return view('register');
})->name('register');
Route::get('/', function () {
    return view('login');
})->name('login');

// 2. Form Submission Endpoints linking to the AuthController
Route::post('/register', [AuthController::class, 'register']);
Route::post('/', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// 3. Protected Dashboard (Only accessible after logging in)
Route::get('/home', function () {
    $user = auth()->user();
    $batasLibur = $user->mode_libur && $user->tgl_mulai_libur
        && \Carbon\Carbon::parse($user->tgl_mulai_libur)->diffInDays(today()) + 1 > 15;

    return view('home', compact('batasLibur'));
})->middleware('auth')->name('home');

// Profile

Route::middleware(['auth'])->group(function () {
    // Konten Keagamaan
    Route::view('/konten-keagamaan', 'konten-keagamaan')->name('konten-keagamaan');

    Route::get('/profile', [ProfileController::class, 'index'])->name('profile');
    Route::put('/profile/update-preferences', [ProfileController::class, 'updatePreferences']);
    Route::get('/profile/contact', [ProfileController::class, 'contactSettings'])->name('profile.contact');
    Route::post('/profile/contact', [ProfileController::class, 'syncContacts'])->name('profile.contact.sync');

    Route::get('/api/notifikasi/preferences', function () {
        $user = auth()->user();

        return response()->json([
            'dnd' => (bool) $user->dnd,
            'notif_adzan_aktif' => (bool) $user->notif_adzan_aktif,
        ]);
    });

    Route::get('/pelacakan-ibadah', function () {
        return view('pelacakanibadah');
    })->name('pelacakan-ibadah');

    Route::get('/pengaturan-notifikasi', function () {
        return view('notifikasi-audio');
    });

    Route::get('/jadwal-sholat', function () {
        return view('jadwal-sholat');
    })->name('jadwal-sholat');

    Route::get('/sholat-sunnah', function () {
        return view('sholatsunnah');
    })->name('sholat-sunnah');

    // Pelacakan ibadah
    Route::get('/api/ibadah', [IbadahController::class, 'index']);
    Route::post('/api/ibadah', [IbadahController::class, 'store']);

    // Masjid Terdekat
    Route::get('/masjid-terdekat', [MasjidTerdekatController::class, 'index'])
        ->name('masjid-terdekat.index');

    Route::post('/masjid-terdekat/search', [MasjidTerdekatController::class, 'search'])
        ->name('masjid-terdekat.search');

    // Fitur Arah Kiblat
    Route::get('/arah-kiblat', [ArahKiblatController::class, 'index'])
        ->name('arah-kiblat');

    Route::post('/arah-kiblat/hitung', [ArahKiblatController::class, 'calculate'])
        ->name('arah-kiblat.calculate');

    // Leaderboard
    Route::get('/leaderboard', [LeaderboardController::class, 'index'])
        ->name('leaderboard');

    // Fitur Pertemanan
    Route::get('/teman', [PertemananController::class, 'index'])
        ->name('teman.index');

    Route::get('/teman/cari', [PertemananController::class, 'search'])
        ->name('teman.search');

    Route::post('/teman/kirim', [PertemananController::class, 'store'])
        ->name('teman.store');

    Route::post('/teman/{id}/terima', [PertemananController::class, 'accept'])
        ->name('teman.accept');

    Route::delete('/teman/{id}/tolak', [PertemananController::class, 'reject'])
        ->name('teman.reject');

    // API Notifikasi Pengingat Sholat Teman
    Route::get('/api/notifikasi-teman', [
        SharedStreakController::class,
        'pollFriendNotifications'
    ])->name('api.notifikasi-teman');

    // Fitur Streak Bersama
    Route::get('/teman/{id}/streak', [
        SharedStreakController::class,
        'show'
    ])->name('teman.streak');

    Route::get('/teman/{id}/streak/pesan', [
        SharedStreakController::class,
        'pollMessages'
    ])->name('teman.streak.pesan');

    Route::post('/teman/{id}/streak/pengingat', [
        SharedStreakController::class,
        'sendReminder'
    ])->name('teman.streak.pengingat');

    Route::get('/api/teman/{id}/streak', [
        SharedStreakController::class,
        'status'
    ])->name('api.teman.streak');

    // API Jenis Sholat Sunnah Khusus
    Route::get('/api/jenis-ibadah', [JenisIbadahController::class, 'index']);
    Route::post('/api/jenis-ibadah', [JenisIbadahController::class, 'store']);
    Route::put('/api/jenis-ibadah/{id}', [JenisIbadahController::class, 'update']);
    Route::delete('/api/jenis-ibadah/{id}', [JenisIbadahController::class, 'destroy']);

    // API suara adzan
    Route::get('/api/suara-adzan', [SuaraAdzanController::class, 'index']);
    Route::post('/api/suara-adzan', [SuaraAdzanController::class, 'store']);
    Route::delete('/api/suara-adzan/{id}', [SuaraAdzanController::class, 'destroy']);
    Route::post('/api/suara-adzan/select', [SuaraAdzanController::class, 'select']);

    // API Streak Pribadi
    Route::get('/api/streak', function (StreakService $streakService) {
        return response()->json(
            $streakService->sync(auth()->user())
        );
    });

    Route::get('/streak', function () {
        return view('streak');
    })->name('streak.index');

    // Statistik dan Progres Ibadah
    Route::get('/api/statistik-ibadah', [StatistikController::class, 'index'])
        ->name('api.statistik-ibadah');

    Route::get('/statistik-progres', function () {
        return view('statistik-progres');
    })->name('statistik-progres');

// UC-05: Personalisasi Sholat Sunnah
    Route::prefix('api/sunnah-personal')->group(function () {
        Route::get('/', [
            SunnahPersonalController::class, 'index'
        ]);

        Route::put('/pilihan', [
            SunnahPersonalController::class, 'simpan'
        ]);

        Route::get('/ringkasan', [
            SunnahPersonalController::class, 'ringkasan'
        ]);

        Route::post('/reminder', [
            SunnahPersonalController::class, 'reminder'
        ]);
    });

    Route::get('/api/notifikasi-teman/unread', [
        SharedStreakController::class,
        'unreadFriendNotifications'
    ])->name('api.notifikasi-teman.unread');

    Route::post('/api/notifikasi-teman/sosial/baca', [SharedStreakController::class, 'markSocialInfoRead'])
        ->name('api.notifikasi-teman.sosial.baca');
});
