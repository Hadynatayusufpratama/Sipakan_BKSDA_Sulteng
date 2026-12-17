<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PorsiStandar extends Model
{
    protected $fillable = [
        'satwa_id',
        'pakan_id',
        'sesi',
        'jumlah',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'decimal:2',
        ];
    }

    public function satwa(): BelongsTo
    {
        return $this->belongsTo(Satwa::class);
    }

    public function pakan(): BelongsTo
    {
        return $this->belongsTo(Pakan::class);
    }
}
