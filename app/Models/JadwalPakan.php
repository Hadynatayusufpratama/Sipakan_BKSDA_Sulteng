<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JadwalPakan extends Model
{
    protected $table = 'jadwal_pakan';

    protected $fillable = [
        'satwa_id',
        'user_id',
        'petugas',
        'tanggal_tugas',
        'status',
        'catatan_petugas',
        'bukti_foto',
        'latitude',
        'longitude',
        'pakan_id',
        'jumlah_pakan',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_pakan' => 'decimal:2',
        ];
    }

    public function satwa(): BelongsTo
    {
        return $this->belongsTo(Satwa::class, 'satwa_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pakan(): BelongsTo
    {
        return $this->belongsTo(Pakan::class);
    }

    public function pakanLogs(): HasMany
    {
        return $this->hasMany(PakanLog::class);
    }
}