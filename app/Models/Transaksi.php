<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Transaksi extends Model
{
    protected $table = 'transaksi';

    public $timestamps = false;

    protected $fillable = [
        'no_transaksi',
        'kunci_idempoten',
        'shift_id',
        'waktu',
        'subtotal',
        'diskon',
        'total',
        'metode_bayar',
        'nominal_bayar',
        'kembalian',
        'referensi_bayar',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'waktu' => 'datetime',
            'subtotal' => 'decimal:2',
            'diskon' => 'decimal:2',
            'total' => 'decimal:2',
            'nominal_bayar' => 'decimal:2',
            'kembalian' => 'decimal:2',
        ];
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class, 'shift_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(DetailTransaksi::class, 'transaksi_id');
    }

    public function retur(): HasMany
    {
        return $this->hasMany(Retur::class, 'transaksi_id');
    }

    public function getRouteKeyName(): string
    {
        return 'id';
    }

    public function isLunas(): bool
    {
        return $this->status === 'lunas';
    }

    public function diskonOtomatis(): float
    {
        return (float) $this->subtotal > 100000 ? round((float) $this->subtotal * 0.05, 2) : 0.0;
    }

    public function diskonManual(): float
    {
        return max(0, (float) $this->diskon - $this->diskonOtomatis());
    }

    public function totalLabaKotor(): float
    {
        return (float) $this->details->sum(
            fn (DetailTransaksi $detail) => ((float) $detail->harga_satuan - (float) $detail->harga_beli) * (int) $detail->jumlah
        );
    }

    public function labelMetode(): string
    {
        return match ($this->metode_bayar) {
            'tunai' => 'Tunai',
            'qris' => 'QRIS',
            'transfer' => 'Transfer Bank',
            default => ucfirst((string) $this->metode_bayar),
        };
    }
}
