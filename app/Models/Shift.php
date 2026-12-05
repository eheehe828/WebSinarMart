<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shift extends Model
{
    protected $table = 'shift';

    public $timestamps = false;

    protected $fillable = [
        'kasir_id',
        'shift_ke',
        'waktu_buka',
        'waktu_tutup',
        'modal_awal',
        'uang_fisik',
        'selisih',
        'terkunci',
        'catatan_klarifikasi',
    ];

    protected function casts(): array
    {
        return [
            'waktu_buka' => 'datetime',
            'waktu_tutup' => 'datetime',
            'modal_awal' => 'decimal:2',
            'uang_fisik' => 'decimal:2',
            'selisih' => 'decimal:2',
            'terkunci' => 'boolean',
            'shift_ke' => 'integer',
        ];
    }

    public function kasir(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'kasir_id');
    }

    public function transaksi(): HasMany
    {
        return $this->hasMany(Transaksi::class, 'shift_id');
    }

    public function pengeluaran(): HasMany
    {
        return $this->hasMany(PengeluaranKas::class, 'shift_id');
    }

    public function koreksi(): HasMany
    {
        return $this->hasMany(KoreksiSelisih::class, 'shift_id')->orderBy('waktu');
    }

    public function isAktif(): bool
    {
        return is_null($this->waktu_tutup) && ! $this->terkunci;
    }

    public function labelShift(): string
    {
        return $this->shift_ke ? 'Shift '.$this->shift_ke : 'Shift';
    }
}
