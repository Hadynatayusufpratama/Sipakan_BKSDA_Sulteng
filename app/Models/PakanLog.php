<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PakanLog extends Model
{
    protected $fillable = [
        'pakan_id',
        'user_id',
        'jadwal_pakan_id',
        'nama_pakan',
        'satuan',
        'jumlah_berkurang',
        'sisa_stok_setelah',
        'nama_petugas',
        'nama_satwa',
        'nama_kandang',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_berkurang' => 'decimal:2',
            'sisa_stok_setelah' => 'decimal:2',
        ];
    }

    public function pakan(): BelongsTo
    {
        return $this->belongsTo(Pakan::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function jadwalPakan(): BelongsTo
    {
        return $this->belongsTo(JadwalPakan::class);
    }
}
