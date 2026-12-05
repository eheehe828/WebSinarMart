<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Retur extends Model
{
    protected $table = 'retur';

    public $timestamps = false;

    protected $fillable = [
        'no_retur',
        'transaksi_id',
        'kode_barang',
        'kode_pengganti',
        'jumlah_pengganti',
        'jumlah',
        'alasan',
        'tindakan',
        'layak_jual',
        'status',
        'disetujui_oleh',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'jumlah_pengganti' => 'integer',
            'layak_jual' => 'boolean',
        ];
    }

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(Transaksi::class, 'transaksi_id');
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'kode_barang', 'kode');
    }

    public function barangPengganti(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'kode_pengganti', 'kode');
    }

    public function penyetuju(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'disetujui_oleh');
    }

    public function labelStatus(): string
    {
        return match ($this->status) {
            'menunggu' => 'Menunggu Persetujuan',
            'disetujui' => 'Disetujui',
            'ditolak' => 'Ditolak',
            default => ucfirst((string) $this->status),
        };
    }

    public function nilaiKerugian(): float
    {
        $detail = $this->transaksi?->details
            ->firstWhere('kode_barang', $this->kode_barang);

        return $detail ? (float) $detail->harga_beli * (int) $this->jumlah : 0.0;
    }

    public function nilaiPengembalian(): float
    {
        $detail = $this->transaksi?->details
            ->firstWhere('kode_barang', $this->kode_barang);

        return $detail ? (float) $detail->harga_satuan * (int) $this->jumlah : 0.0;
    }
}
