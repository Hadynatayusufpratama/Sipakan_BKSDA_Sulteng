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
        'jenis_transaksi',
        'jumlah_berkurang',
        'jumlah_masuk',
        'sisa_stok_setelah',
        'nama_petugas',
        'nama_satwa',
        'sumber',
        'catatan',
        'sesi',
        'verified_at',
        'berat_satwa_kg',
        'porsi_rekomendasi',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_berkurang' => 'decimal:2',
            'jumlah_masuk' => 'decimal:2',
            'sisa_stok_setelah' => 'decimal:2',
            'verified_at' => 'datetime',
            'berat_satwa_kg' => 'decimal:2',
            'porsi_rekomendasi' => 'decimal:2',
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

    public function getJenisMutasiAttribute(): string
    {
        return $this->jenis_transaksi === 'penambahan' ? 'masuk' : 'keluar';
    }
}
