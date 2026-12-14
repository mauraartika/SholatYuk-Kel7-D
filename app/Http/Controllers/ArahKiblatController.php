<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ArahKiblatController extends Controller
{
    // Koordinat Ka'bah
    private $kaabaLat = 21.4225;
    private $kaabaLng = 39.8262;

    // Menampilkan halaman arah kiblat
    public function index()
    {
        return view('arahkiblat');
    }

    // Menghitung arah kiblat berdasarkan koordinat GPS
    public function calculate(Request $request)
    {
        // Validasi koordinat yang dikirim dari browser
        $validated = $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ]);

        // Mengambil koordinat pengguna
        $userLat = (float) $validated['latitude'];
        $userLng = (float) $validated['longitude'];

        // Mengubah derajat menjadi radian
        $phi1 = deg2rad($userLat);
        $phi2 = deg2rad($this->kaabaLat);

        // Menghitung selisih garis bujur
        $deltaLng = deg2rad(
            $this->kaabaLng - $userLng
        );

        // Perhitungan arah kiblat
        $y = sin($deltaLng);

        $x = cos($phi1) * tan($phi2)
            - sin($phi1) * cos($deltaLng);

        // Menghitung sudut arah kiblat
        $bearing = rad2deg(atan2($y, $x));

        // Memastikan sudut berada pada rentang 0-360 derajat
        $qiblaBearing = fmod($bearing + 360, 360);

        // Mengirim hasil dalam format JSON
        return response()->json([
            'success' => true,
            'latitude' => $userLat,
            'longitude' => $userLng,
            'qiblaBearing' => round($qiblaBearing, 2),
            'direction' => $this->getDirection($qiblaBearing),
        ]);
    }

    // Menentukan arah mata angin
    private function getDirection($degree)
    {
        $directions = [
            'Utara', 'Timur Laut', 'Timur', 'Tenggara', 'Selatan', 'Barat Daya', 'Barat', 'Barat Laut',
        ];

        $index = (int) round($degree / 45) % 8;

        return $directions[$index];
    }
}
