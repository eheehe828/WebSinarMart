<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReturPemasok extends Model
{
    protected $table = 'retur_pemasok';

    public $timestamps = false;

    protected $fillable = ['penerimaan_id', 'kode_barang', 'jumlah', 'alasan', 'status'];

    public function penerimaan(): BelongsTo
    {
        return $this->belongsTo(Penerimaan::class, 'penerimaan_id');
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'kode_barang', 'kode');
    }
}
