<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pakan extends Model
{
    protected $fillable = [
        'nama_pakan',
        'satuan',
        'jumlah_stok',
        'batas_minimum',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_stok' => 'decimal:2',
            'batas_minimum' => 'decimal:2',
        ];
    }

    public function isLowStock(): bool
    {
        return (float) $this->jumlah_stok <= (float) $this->batas_minimum;
    }

    public function logs(): HasMany
    {
        return $this->hasMany(PakanLog::class);
    }
}
