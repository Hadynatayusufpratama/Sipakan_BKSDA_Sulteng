<?php

namespace App\Services;

use App\Models\JadwalPakan;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

class FeedingSessionResolver
{
    private const TIMEZONE = 'Asia/Makassar';

    public function deadlineAt(JadwalPakan $schedule): Carbon
    {
        $session = JadwalPakan::SESSIONS[$schedule->sesi] ?? null;

        if ($session === null) {
            throw new InvalidArgumentException("Sesi pakan tidak valid: {$schedule->sesi}");
        }

        return Carbon::parse($schedule->tanggal_tugas, self::TIMEZONE)
            ->setTimeFromTimeString($session['deadline']);
    }

    public function isOnTime(JadwalPakan $schedule): bool
    {
        if ($schedule->status !== 'Selesai' || $schedule->updated_at === null) {
            return false;
        }

        $completedAt = $schedule->updated_at->copy()->timezone(self::TIMEZONE);
        $taskDate = Carbon::parse($schedule->tanggal_tugas, self::TIMEZONE)->toDateString();

        return $completedAt->toDateString() === $taskDate
            && $completedAt->lessThanOrEqualTo($this->deadlineAt($schedule));
    }

    public function isMissed(JadwalPakan $schedule, Carbon $now): bool
    {
        return $schedule->status === 'Pending'
            && $this->deadlineAt($schedule)->lessThanOrEqualTo($now->copy()->timezone(self::TIMEZONE));
    }
}
