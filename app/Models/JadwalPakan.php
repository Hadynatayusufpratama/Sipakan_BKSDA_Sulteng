<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

class JadwalPakan extends Model
{
    public const SESSION_PAGI = 'Pagi';

    public const SESSION_SORE = 'Sore';

    public const SESSIONS = [
        self::SESSION_PAGI => ['start' => '07:00', 'deadline' => '11:00'],
        self::SESSION_SORE => ['start' => '15:00', 'deadline' => '17:00'],
    ];

    protected $table = 'jadwal_pakan';

    protected $fillable = [
        'satwa_id',
        'user_id',
        'petugas',
        'tanggal_tugas',
        'sesi',
        'status',
        'checkpoint_at',
        'reported_at',
        'catatan_petugas',
        'bukti_foto',
        'bukti_fotos',
        'bukti_dokumen',
        'latitude',
        'longitude',
        'pakan_id',
        'jumlah_pakan',
        'berat_satwa_kg',
        'porsi_rekomendasi',
    ];

    protected function casts(): array
    {
        return [
            'checkpoint_at' => 'datetime',
            'reported_at' => 'datetime',
            'jumlah_pakan' => 'decimal:2',
            'berat_satwa_kg' => 'decimal:2',
            'porsi_rekomendasi' => 'decimal:2',
            'bukti_fotos' => 'array',
        ];
    }

    public function izinPetugas(): HasOne
    {
        return $this->hasOne(IzinPetugas::class);
    }

    public function hasApprovedLeave(): bool
    {
        return $this->izinPetugas?->status === IzinPetugas::STATUS_APPROVED;
    }

    public function getSesiAttribute(?string $value): ?string
    {
        return self::normalizeSession($value) ?? $value;
    }

    public function setSesiAttribute(?string $value): void
    {
        $this->attributes['sesi'] = self::normalizeSession($value) ?? $value;
    }

    public static function normalizeSession(?string $session): ?string
    {
        return match (strtolower(trim($session ?? ''))) {
            'pagi' => self::SESSION_PAGI,
            'sore' => self::SESSION_SORE,
            default => null,
        };
    }

    public function scopeForSession(Builder $query, string $session): Builder
    {
        $normalizedSession = self::normalizeSession($session);
        if ($normalizedSession === null) {
            throw new InvalidArgumentException("Sesi pakan tidak valid: {$session}");
        }

        return $query->whereRaw('LOWER(sesi) = ?', [strtolower($normalizedSession)]);
    }

    public function getFotoLaporanAttribute(): array
    {
        $photos = is_array($this->bukti_fotos) ? $this->bukti_fotos : [];
        $photos = array_values(array_filter(
            $photos,
            static fn ($path) => is_string($path) && $path !== ''
        ));

        return $photos !== []
            ? $photos
            : ($this->bukti_foto ? [$this->bukti_foto] : []);
    }

    public function getDisplayStatusAttribute(): string
    {
        if ($this->hasApprovedLeave()) {
            return 'Berhalangan';
        }

        if ($this->status === 'Selesai') {
            return 'Selesai';
        }

        $taskDate = Carbon::parse($this->tanggal_tugas, 'Asia/Makassar');
        $todayWita = Carbon::now('Asia/Makassar')->startOfDay();

        return $taskDate->isBefore($todayWita)
            ? 'Tidak Selesai'
            : 'Belum Diberi Makan';
    }

    public function getSesiWaktuAttribute(): string
    {
        $session = self::SESSIONS[$this->sesi] ?? null;

        return $session
            ? 'Mulai '.$session['start'].' – Deadline '.$session['deadline'].' WITA'
            : 'Sesi tidak dikenal';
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

    public function getReportedAtWitaAttribute(): ?Carbon
    {
        return $this->reported_at?->copy()->timezone('Asia/Makassar');
    }
}