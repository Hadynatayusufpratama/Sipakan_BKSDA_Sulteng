<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SatwaKematian extends Model
{
    protected $table = 'satwa_kematian';

    protected $fillable = [
        'satwa_id',
        'terjadi_at',
        'penyebab',
        'jumlah_ekor',
        'dilaporkan_oleh',
        'user_id',
        'dokumentasi',
    ];

    protected function casts(): array
    {
        return ['terjadi_at' => 'datetime'];
    }

    public function satwa(): BelongsTo
    {
        return $this->belongsTo(Satwa::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
