<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('jadwal_pakan')
            ->select(['id', 'satwa_id', 'tanggal_tugas'])
            ->whereRaw('LOWER(sesi) = ?', ['pagi'])
            ->orderBy('id')
            ->chunkById(500, function ($schedules): void {
                $soreIds = $schedules
                    ->filter(function ($schedule): bool {
                        $dayOfYear = Carbon::parse($schedule->tanggal_tugas)->dayOfYear;

                        return ($dayOfYear + (int) $schedule->satwa_id) % 2 !== 0;
                    })
                    ->pluck('id')
                    ->all();

                if ($soreIds !== []) {
                    DB::table('jadwal_pakan')
                        ->whereIn('id', $soreIds)
                        ->update(['sesi' => 'Sore']);
                }
            });
    }

    public function down(): void
    {
        // A safe inverse cannot distinguish these inferred legacy values from later assignments.
    }
};
