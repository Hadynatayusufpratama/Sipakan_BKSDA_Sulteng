<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IzinPetugas extends Model
{
    public const STATUS_PENDING = 'menunggu';

    public const STATUS_APPROVED = 'disetujui';

    public const STATUS_REJECTED = 'ditolak';

    protected $fillable = [
        'jadwal_pakan_id',
        'user_id',
        'nama_petugas',
        'jenis_izin',
        'alasan',
        'bukti_dokumen',
        'status',
        'ditinjau_oleh',
        'ditinjau_at',
        'catatan_admin',
    ];

    protected function casts(): array
    {
        return ['ditinjau_at' => 'datetime'];
    }

    public function jadwalPakan(): BelongsTo
    {
        return $this->belongsTo(JadwalPakan::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function ditinjauOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditinjau_oleh');
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }
}
