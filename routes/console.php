<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Carbon;
use App\Services\MonthlyFeedingScheduleGenerator;
use Symfony\Component\Console\Command\Command;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('jadwal:sync-session-officers {month : Periode jadwal dalam format YYYY-MM}', function (
    MonthlyFeedingScheduleGenerator $scheduleGenerator
): int {
    $monthValue = $this->argument('month');
    if (! preg_match('/^\d{4}-\d{2}$/', $monthValue)) {
        $this->error('Periode harus menggunakan format YYYY-MM, misalnya 2026-11.');

        return Command::FAILURE;
    }

    try {
        $month = Carbon::createFromFormat('!Y-m', $monthValue, 'Asia/Makassar');
    } catch (\InvalidArgumentException|\ValueError) {
        $month = null;
    }

    if ($month === null || $month->format('Y-m') !== $monthValue) {
        $this->error('Periode jadwal tidak valid.');

        return Command::FAILURE;
    }

    $result = $scheduleGenerator->synchronizeExistingAssignments($month);
    $this->info(
        "{$result['officer_mismatches']} pasangan berbeda petugas ditemukan; ".
        "{$result['repaired_pairs']} pasangan aman disinkronkan ".
        "({$result['updated_schedules']} jadwal diperbarui)."
    );

    if ($result['officer_pairs_protected'] > 0) {
        $this->warn(
            "{$result['officer_pairs_protected']} pasangan dengan laporan/progres aktif tidak diubah; ".
            'periksa manual agar riwayat petugas tetap akurat.'
        );
    }

    return Command::SUCCESS;
})->purpose('Sinkronkan petugas jadwal Pagi dan Sore tanpa mengubah laporan/progres aktif');
