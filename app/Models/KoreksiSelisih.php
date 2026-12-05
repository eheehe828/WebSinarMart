<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KoreksiSelisih extends Model
{
    protected $table = 'koreksi_selisih';

    public $timestamps = false;

    protected $fillable = [
        'shift_id',
        'pengguna_id',
        'waktu',
        'nilai_koreksi',
        'alasan',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'waktu' => 'datetime',
            'nilai_koreksi' => 'decimal:2',
        ];
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class, 'shift_id');
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'pengguna_id');
    }
}
