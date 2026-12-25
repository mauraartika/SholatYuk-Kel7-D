<?php

namespace Database\Seeders;

use App\Models\JenisIbadah;
use Illuminate\Database\Seeder;

class SunnahCatalogSeeder extends Seeder
{
    public function run(): void
    {
        // Tidak mengubah ID, jenis wajib, atau data sunnah yang telah ada.
        foreach (['Rawatib','Dhuha','Tahajud','Witir','Istikharah','Tahiyatul Masjid'] as $nama) {
            JenisIbadah::firstOrCreate(
                ['user_id' => null, 'nama_ibadah' => $nama, 'kategori' => 'sunnah']
            );
        }
    }
}
