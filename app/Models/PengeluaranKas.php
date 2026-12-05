<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengeluaranKas extends Model
{
    protected $table = 'pengeluaran_kas';

    public $timestamps = false;

    protected $fillable = ['shift_id', 'jumlah', 'keterangan', 'disetujui_oleh', 'waktu'];

    protected function casts(): array
    {
        return [
            'waktu' => 'datetime',
            'jumlah' => 'decimal:2',
        ];
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class, 'shift_id');
    }

    public function penyetuju(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'disetujui_oleh');
    }
}
