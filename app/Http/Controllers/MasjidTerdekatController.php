<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MasjidTerdekatController extends Controller
{
    // Menampilkan halaman Masjid Terdekat.
    public function index()
    {
        return view('masjidterdekat');
    }

    // Mencari masjid berdasarkan lokasi dan radius pengguna.
    public function search(Request $request)
    {
        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'radius' => ['required', 'integer', 'in:1000,3000,5000,10000'],
        ]);

        $latitude = (float) $validated['latitude'];
        $longitude = (float) $validated['longitude'];
        $radius = (int) $validated['radius'];

        $query = "
            [out:json][timeout:25];
            (
                nwr[\"amenity\"=\"place_of_worship\"][\"religion\"=\"muslim\"]
                    (around:{$radius},{$latitude},{$longitude});

                nwr[\"building\"=\"mosque\"]
                    (around:{$radius},{$latitude},{$longitude});
            );
            out center tags;
        ";

        // Beberapa server alternatif Overpass API.
        $endpoints = [
            'https://overpass-api.de/api/interpreter',
            'https://overpass.kumi.systems/api/interpreter',
            'https://overpass.private.coffee/api/interpreter',
        ];

        $elements = null;
        $lastError = null;

        foreach ($endpoints as $endpoint) {
            try {
                $response = Http::asForm()
                    ->acceptJson()
                    ->connectTimeout(10)
                    ->timeout(35)
                    ->withHeaders([
                        'User-Agent' => 'SholatYuk/1.0',
                    ])
                    ->post($endpoint, [
                        'data' => $query,
                    ]);

                if (!$response->successful()) {
                    throw new \RuntimeException(
                        "Overpass API merespons HTTP {$response->status()}."
                    );
                }

                $result = $response->json();

                if (!isset($result['elements']) ||
                    !is_array($result['elements'])) {

                    Log::warning('Respons Overpass bukan JSON yang valid.', [
                        'endpoint' => $endpoint,
                        'status' => $response->status(),
                        'content_type' => $response->header('Content-Type'),
                        'body' => substr($response->body(), 0, 500),
                    ]);

                    throw new \RuntimeException(
                        'Format respons Overpass API tidak valid.'
                    );
                }

                $elements = $result['elements'];
                break;

            } catch (\Throwable $error) {
                $lastError = $error;

                Log::warning('Overpass API gagal diakses.', [
                    'endpoint' => $endpoint,
                    'error' => $error->getMessage(),
                ]);
            }
        }

        if ($elements === null) {
            Log::error('Semua endpoint Overpass API gagal.', [
                'error' => $lastError?->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Server data masjid sedang tidak tersedia. Silakan coba lagi.',
            ], 502);
        }

        // Menghindari data OSM ganda.
        $uniqueElements = collect($elements)
            ->unique(fn ($item) => ($item['type'] ?? '') . '-' . ($item['id'] ?? ''));

        $mosques = $uniqueElements
            ->map(function ($item) use ($latitude, $longitude) {
                $lat = $item['lat'] ?? $item['center']['lat'] ?? null;
                $lng = $item['lon'] ?? $item['center']['lon'] ?? null;

                if ($lat === null || $lng === null) {
                    return null;
                }

                $tags = $item['tags'] ?? [];

                $distance = $this->calculateDistance(
                    $latitude,
                    $longitude,
                    (float) $lat,
                    (float) $lng
                );

                return [
                    'id' => ($item['type'] ?? 'osm') . '-' . ($item['id'] ?? ''),
                    'name' => $tags['name'] ?? 'Masjid tanpa nama',
                    'lat' => (float) $lat,
                    'lng' => (float) $lng,
                    'address' => $tags['addr:full']
                        ?? $tags['addr:street']
                        ?? $tags['addr:place']
                        ?? 'Alamat belum tersedia',
                    'distance' => round($distance, 2),
                ];
            })
            ->filter()
            ->sortBy('distance')
            ->values();

        return response()->json([
            'success' => true,
            'message' => 'Data masjid berhasil ditemukan.',
            'count' => $mosques->count(),
            'data' => $mosques,
        ]);
    }

    /**
     * Menghitung jarak dua koordinat menggunakan rumus Haversine.
     * Hasil dalam kilometer.
     */
    private function calculateDistance(
        float $lat1,
        float $lon1,
        float $lat2,
        float $lon2
    ): float {
        $earthRadius = 6371;

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1))
            * cos(deg2rad($lat2))
            * sin($dLon / 2) ** 2;

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c;
    }
}
