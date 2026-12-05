<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class Pengguna extends Authenticatable
{
    protected $table = 'pengguna';

    protected $primaryKey = 'id';

    public $incrementing = true;

    public $timestamps = false;

    protected $fillable = [
        'nama',
        'username',
        'password_hash',
        'peran',
        'pemasok_id',
        'aktif',
    ];

    protected $hidden = [
        'password_hash',
    ];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
        ];
    }

    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function isPemilik(): bool
    {
        return $this->peran === 'pemilik';
    }

    public function isKasir(): bool
    {
        return $this->peran === 'kasir';
    }

    public function isAdminGudang(): bool
    {
        return $this->peran === 'admin_gudang';
    }

    public function isPemasok(): bool
    {
        return $this->peran === 'pemasok';
    }

    public function labelPeran(): string
    {
        return match ($this->peran) {
            'pemilik' => 'Pemilik',
            'kasir' => 'Kasir',
            'admin_gudang' => 'Admin Gudang',
            'pemasok' => 'Pemasok',
            default => ucfirst((string) $this->peran),
        };
    }

    public function pemasok(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Pemasok::class, 'pemasok_id');
    }

    public function shiftAktif(): ?Shift
    {
        return $this->shifts()
            ->whereNull('waktu_tutup')
            ->where('terkunci', false)
            ->latest('waktu_buka')
            ->first();
    }

    public function shifts()
    {
        return $this->hasMany(Shift::class, 'kasir_id');
    }
}
