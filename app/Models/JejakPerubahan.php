<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JejakPerubahan extends Model
{
    protected $table = 'jejak_perubahan';

    public $timestamps = false;

    protected $fillable = [
        'waktu',
        'pengguna_id',
        'tabel',
        'aksi',
        'nilai_lama',
        'nilai_baru',
        'alasan',
    ];

    protected function casts(): array
    {
        return [
            'waktu' => 'datetime',
        ];
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'pengguna_id');
    }

    public static function catat(
        string $tabel,
        string $aksi,
        ?string $nilaiLama = null,
        ?string $nilaiBaru = null,
        ?string $alasan = null,
        ?int $penggunaId = null
    ): self {
        return self::create([
            'waktu' => now(),
            'pengguna_id' => $penggunaId ?? auth()->id(),
            'tabel' => $tabel,
            'aksi' => $aksi,
            'nilai_lama' => $nilaiLama,
            'nilai_baru' => $nilaiBaru,
            'alasan' => $alasan,
        ]);
    }
}
