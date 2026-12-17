<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Satwa extends Model
{
    protected $table = 'satwa';

    protected $fillable = [
        'nama_satwa',
        'asal_usul_satwa',
        'kategori',
        'jumlah_ekor',
        'berat_kg',
        'catatan',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'berat_kg' => 'decimal:2',
        ];
    }

    public function porsiStandar(): HasMany
    {
        return $this->hasMany(PorsiStandar::class);
    }

    public function kematian(): HasMany
    {
        return $this->hasMany(SatwaKematian::class);
    }

    public function jadwalPakan(): HasMany
    {
        return $this->hasMany(JadwalPakan::class, 'satwa_id');
    }
}