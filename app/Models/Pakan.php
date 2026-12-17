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

    public function stockStatus(): string
    {
        if ((float) $this->jumlah_stok <= 0) {
            return 'kritis';
        }

        return $this->isLowStock() ? 'menipis' : 'aman';
    }

    public function formatQuantity(float|int|string $quantity): string
    {
        return self::formatQuantityForUnit($quantity, $this->satuan);
    }

    public static function formatQuantityForUnit(float|int|string $quantity, string $unit): string
    {
        $unit = self::normalizeUnit($unit);

        return self::formatNumber($quantity) . ($unit !== '' ? ' ' . $unit : '');
    }

    public static function normalizeUnit(string $unit): string
    {
        $unit = strtolower(trim($unit));
        $normalized = preg_replace('/^\d+(?:[.,]\d+)?\s*/u', '', $unit);

        return trim($normalized ?? $unit);
    }

    private static function formatNumber(float|int|string $value): string
    {
        return rtrim(rtrim(number_format((float) $value, 2, ',', '.'), '0'), ',');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(PakanLog::class);
    }

    public function porsiStandar(): HasMany
    {
        return $this->hasMany(PorsiStandar::class);
    }
}
