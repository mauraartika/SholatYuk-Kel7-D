<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PreferensiSunnah extends Model
{
    protected $table = 'preferensi_sunnah';
    protected $fillable = ['user_id', 'jenis_ibadah_id', 'is_aktif', 'reminder_aktif', 'jam_reminder'];
    protected $casts = ['is_aktif' => 'boolean', 'reminder_aktif' => 'boolean'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function jenisIbadah(): BelongsTo
    {
        return $this->belongsTo(JenisIbadah::class);
    }
}
