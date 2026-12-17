<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IbadahSholat extends Model
{
    protected $table = 'ibadah_sholat';

    protected $fillable = [
        'user_id',
        'jenis_ibadah_id',
        'tanggal',
        'waktu_pelaksanaan',
        'status',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function jenisIbadah(): BelongsTo
    {
        return $this->belongsTo(JenisIbadah::class);
    }

   
}
