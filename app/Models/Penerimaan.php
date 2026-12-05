<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Penerimaan extends Model
{
    protected $table = 'penerimaan';

    public $timestamps = false;

    protected $fillable = [
        'po_id',
        'no_faktur',
        'pemasok_id',
        'tanggal',
        'status_verifikasi',
        'status_bayar',
        'jatuh_tempo',
        'dilunasi_pada',
        'dilunasi_oleh',
        'catatan_bayar',
        'dibuat_oleh',
        'diverifikasi_oleh',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'jatuh_tempo' => 'date',
            'dilunasi_pada' => 'date',
        ];
    }

    public function pemasok(): BelongsTo
    {
        return $this->belongsTo(Pemasok::class, 'pemasok_id');
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'po_id');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'dibuat_oleh');
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'diverifikasi_oleh');
    }

    public function pelunas(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'dilunasi_oleh');
    }

    public function details(): HasMany
    {
        return $this->hasMany(DetailPenerimaan::class, 'penerimaan_id');
    }

    public function returPemasok(): HasMany
    {
        return $this->hasMany(ReturPemasok::class, 'penerimaan_id');
    }

    public function totalFaktur(): int
    {
        return (int) $this->details->sum('jumlah_faktur');
    }

    public function totalBaik(): int
    {
        return (int) $this->details->sum('jumlah_baik');
    }

    public function totalRusak(): int
    {
        return (int) $this->details->sum('jumlah_rusak');
    }

    public function labelVerifikasi(): string
    {
        return match ($this->status_verifikasi) {
            'menunggu' => 'Menunggu Verifikasi',
            'disetujui' => 'Disetujui',
            'ditolak' => 'Ditolak',
            default => ucfirst((string) $this->status_verifikasi),
        };
    }

    public function sudahLunas(): bool
    {
        return $this->status_bayar === 'tunai' || $this->dilunasi_pada !== null;
    }

    public function labelPembayaran(): string
    {
        if ($this->status_bayar === 'tunai') {
            return 'Lunas (Tunai)';
        }

        return $this->dilunasi_pada !== null ? 'Lunas (Utang)' : 'Utang Dagang';
    }

    public function totalNilai(): float
    {
        return (float) $this->details->sum(function (DetailPenerimaan $detail) {
            $harga = (float) ($detail->barang?->harga_beli ?? 0);

            return $harga * (int) $detail->jumlah_faktur;
        });
    }
}
