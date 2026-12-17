<?php

namespace App\Services;

use App\Models\JadwalPakan;
use App\Models\PakanLog;
use App\Models\Satwa;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class MonthlyFeedingScheduleGenerator
{
    /**
     * @return array{animals: int, days: int, sessions: int, planned: int, existing: int, matching_existing: int, new_tasks: int, replaced: int, officer_mismatches: int, officer_pairs_repairable: int, officer_pairs_protected: int, error?: string}
     */
    public function preview(
        Carbon $month,
        ?array $satwaIds = null,
        ?array $petugasIds = null,
        ?array $sessions = null
    ): array {
        $sessions = $this->normalizeSessions($sessions);
        $start = $month->copy()->startOfMonth();
        $end = $month->copy()->endOfMonth();
        $satwaQuery = Satwa::query()->where('is_active', true)->orderBy('id');
        if ($satwaIds !== null) {
            $satwaQuery->whereIn('id', $satwaIds);
        }
        $satwaList = $satwaQuery->get();

        if ($satwaIds !== null && $satwaList->count() !== count(array_unique($satwaIds))) {
            return $this->previewError('Pilih hanya satwa yang masih aktif.');
        }

        $petugasQuery = User::query()
            ->where('role', 'petugas')
            ->where('is_active', true)
            ->whereNotNull('approved_at')
            ->orderBy('id');
        if ($petugasIds !== null) {
            $petugasQuery->whereIn('id', $petugasIds);
        }
        $petugasList = $petugasQuery->get(['id']);

        if ($petugasIds !== null && $petugasList->count() !== count(array_unique($petugasIds))) {
            return $this->previewError('Pilih hanya Petugas aktif dan terverifikasi.');
        }

        if ($satwaList->isEmpty()) {
            return $this->previewError('Belum ada satwa aktif untuk dijadwalkan.');
        }

        if ($petugasList->isEmpty()) {
            return $this->previewError('Belum ada akun Petugas aktif dan terverifikasi untuk menerima jadwal.');
        }

        $periodSchedules = JadwalPakan::query()
            ->with('izinPetugas')
            ->whereBetween('tanggal_tugas', [$start->toDateString(), $end->toDateString()])
            ->whereIn('satwa_id', $satwaList->modelKeys())
            ->get();
        $replaceableIds = count($sessions) === count(JadwalPakan::SESSIONS)
            ? $this->replaceableDraftIds($periodSchedules)
            : collect();
        $pairConsistency = $this->inspectOfficerPairs(
            $periodSchedules->reject(fn (JadwalPakan $schedule) => $replaceableIds->contains($schedule->id))
        );
        $requestedSessions = array_fill_keys($sessions, true);
        $existingKeys = [];
        $matchingExisting = 0;

        foreach ($periodSchedules as $schedule) {
            $session = JadwalPakan::normalizeSession($schedule->sesi);
            if ($session === null || ! isset($requestedSessions[$session])) {
                continue;
            }

            $matchingExisting++;
            if (! $replaceableIds->contains($schedule->id)) {
                $existingKeys[$schedule->tanggal_tugas.':'.$schedule->satwa_id.':'.$session] = true;
            }
        }

        $days = $end->day;
        $planned = $satwaList->count() * $days * count($sessions);

        return [
            'animals' => $satwaList->count(),
            'days' => $days,
            'sessions' => count($sessions),
            'planned' => $planned,
            'existing' => $periodSchedules->count(),
            'matching_existing' => $matchingExisting,
            'new_tasks' => max($planned - count($existingKeys), 0),
            'replaced' => $replaceableIds->count(),
            'officer_mismatches' => $pairConsistency['officer_mismatches'],
            'officer_pairs_repairable' => $pairConsistency['officer_pairs_repairable'],
            'officer_pairs_protected' => $pairConsistency['officer_pairs_protected'],
        ];
    }

    /**
     * @return array{created: int, replaced: int, repaired_pairs: int, updated_schedules: int, protected_pairs: int, error?: string}
     */
    public function generate(
        Carbon $month,
        ?array $satwaIds = null,
        ?array $petugasIds = null,
        ?array $sessions = null
    ): array
    {
        $sessions = $this->normalizeSessions($sessions);

        return DB::transaction(function () use ($month, $satwaIds, $petugasIds, $sessions) {
            $start = $month->copy()->startOfMonth();
            $end = $month->copy()->endOfMonth();

            $satwaQuery = Satwa::query()
                ->where('is_active', true)
                ->orderBy('id')
                ->lockForUpdate();
            if ($satwaIds !== null) {
                $satwaQuery->whereIn('id', $satwaIds);
            }
            $satwaList = $satwaQuery->get();

            if ($satwaIds !== null && $satwaList->count() !== count(array_unique($satwaIds))) {
                return ['created' => 0, 'replaced' => 0, 'error' => 'Pilih hanya satwa yang masih aktif.'];
            }

            $petugasQuery = User::query()
                ->where('role', 'petugas')
                ->where('is_active', true)
                ->whereNotNull('approved_at')
                ->orderBy('id')
                ->lockForUpdate();
            if ($petugasIds !== null) {
                $petugasQuery->whereIn('id', $petugasIds);
            }
            $petugasList = $petugasQuery->get(['id', 'name']);

            if ($petugasIds !== null && $petugasList->count() !== count(array_unique($petugasIds))) {
                return ['created' => 0, 'replaced' => 0, 'error' => 'Pilih hanya Petugas aktif dan terverifikasi.'];
            }

            if ($satwaList->isEmpty()) {
                return ['created' => 0, 'replaced' => 0, 'error' => 'Belum ada satwa aktif untuk dijadwalkan.'];
            }

            if ($petugasList->isEmpty()) {
                return ['created' => 0, 'replaced' => 0, 'error' => 'Belum ada akun Petugas aktif dan terverifikasi untuk menerima jadwal.'];
            }

            $satwaKeys = $satwaList->modelKeys();
            $periodSchedules = JadwalPakan::query()
                ->with('izinPetugas')
                ->whereBetween('tanggal_tugas', [$start->toDateString(), $end->toDateString()])
                ->whereIn('satwa_id', $satwaKeys)
                ->lockForUpdate()
                ->get();
            $replaceableIds = count($sessions) === count(JadwalPakan::SESSIONS)
                ? $this->replaceableDraftIds($periodSchedules)
                : collect();

            if ($replaceableIds->isNotEmpty()) {
                JadwalPakan::query()->whereIn('id', $replaceableIds)->delete();
            }

            $existingSchedules = JadwalPakan::query()
                ->whereBetween('tanggal_tugas', [$start->toDateString(), $end->toDateString()])
                ->whereIn('satwa_id', $satwaKeys)
                ->get();
            $pairSync = $this->inspectOfficerPairs($existingSchedules, true);
            $existingByAnimalDay = $existingSchedules->groupBy(
                fn (JadwalPakan $schedule) => $schedule->tanggal_tugas.':'.$schedule->satwa_id
            );
            $existingKeys = $existingSchedules->mapWithKeys(
                fn (JadwalPakan $schedule) => [
                    $schedule->tanggal_tugas.':'.$schedule->satwa_id.':'.$schedule->sesi => true,
                ]
            );

            $workload = JadwalPakan::query()
                ->whereBetween('tanggal_tugas', [$start->toDateString(), $end->toDateString()])
                ->whereDoesntHave('izinPetugas', fn ($query) => $query->where('status', 'disetujui'))
                ->whereIn('user_id', $petugasList->modelKeys())
                ->selectRaw('user_id, COUNT(*) as total')
                ->groupBy('user_id')
                ->pluck('total', 'user_id')
                ->map(fn ($total) => (int) $total);

            foreach ($petugasList as $petugas) {
                $workload->put($petugas->id, $workload->get($petugas->id, 0));
            }

            $created = 0;
            for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
                foreach ($satwaList->shuffle() as $satwa) {
                    $pairKey = $date->toDateString().':'.$satwa->id;
                    $pairSchedules = $existingByAnimalDay->get($pairKey, collect());
                    $keptSchedule = $pairSchedules->first(
                        fn (JadwalPakan $schedule) => JadwalPakan::normalizeSession($schedule->sesi)
                            === JadwalPakan::SESSION_PAGI
                    ) ?? $pairSchedules->first();
                    $assignedPetugas = $keptSchedule
                        ? $petugasList->first(
                            fn (User $candidate) => (int) $candidate->id === (int) $keptSchedule->user_id
                        )
                        : null;
                    $assignedUserId = $keptSchedule?->user_id;
                    $assignedPetugasName = $keptSchedule?->petugas;

                    if ($keptSchedule === null) {
                        $lowestWorkload = $workload->min();
                        $assignedPetugas = $petugasList
                            ->filter(fn (User $candidate) => $workload->get($candidate->id) === $lowestWorkload)
                            ->values()
                            ->random();
                        $assignedUserId = $assignedPetugas->id;
                        $assignedPetugasName = $assignedPetugas->name;
                    }

                    foreach ($sessions as $session) {
                        $scheduleKey = $pairKey.':'.$session;
                        if ($existingKeys->has($scheduleKey)) {
                            continue;
                        }

                        JadwalPakan::create([
                            'satwa_id' => $satwa->id,
                            'user_id' => $assignedUserId,
                            'petugas' => $assignedPetugasName,
                            'tanggal_tugas' => $date->toDateString(),
                            'sesi' => $session,
                            'status' => 'Pending',
                        ]);

                        if ($assignedPetugas !== null) {
                            $workload->put(
                                $assignedPetugas->id,
                                $workload->get($assignedPetugas->id, 0) + 1
                            );
                        }
                        $existingKeys->put($scheduleKey, true);
                        $created++;
                    }
                }
            }

            return [
                'created' => $created,
                'replaced' => $replaceableIds->count(),
                'repaired_pairs' => $pairSync['repaired_pairs'],
                'updated_schedules' => $pairSync['updated_schedules'],
                'protected_pairs' => $pairSync['officer_pairs_protected'],
            ];
        });
    }

    /**
     * Safely synchronize same-day Pagi/Sore assignments for a selected month.
     *
     * @return array{officer_mismatches: int, officer_pairs_repairable: int, officer_pairs_protected: int, repaired_pairs: int, updated_schedules: int}
     */
    public function synchronizeExistingAssignments(Carbon $month): array
    {
        return DB::transaction(function () use ($month): array {
            $schedules = JadwalPakan::query()
                ->whereBetween('tanggal_tugas', [
                    $month->copy()->startOfMonth()->toDateString(),
                    $month->copy()->endOfMonth()->toDateString(),
                ])
                ->orderBy('tanggal_tugas')
                ->orderBy('satwa_id')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            return $this->inspectOfficerPairs($schedules, true);
        });
    }

    /**
     * @return array{officer_mismatches: int, officer_pairs_repairable: int, officer_pairs_protected: int, repaired_pairs: int, updated_schedules: int}
     */
    private function inspectOfficerPairs(Collection $schedules, bool $applyRepairs = false): array
    {
        $result = [
            'officer_mismatches' => 0,
            'officer_pairs_repairable' => 0,
            'officer_pairs_protected' => 0,
            'repaired_pairs' => 0,
            'updated_schedules' => 0,
        ];

        if ($schedules->isEmpty()) {
            return $result;
        }

        $loggedScheduleIds = PakanLog::query()
            ->whereIn('jadwal_pakan_id', $schedules->modelKeys())
            ->pluck('jadwal_pakan_id')
            ->all();

        foreach ($schedules->groupBy(
            fn (JadwalPakan $schedule) => $schedule->tanggal_tugas.':'.$schedule->satwa_id
        ) as $pairSchedules) {
            $identities = $pairSchedules
                ->map(fn (JadwalPakan $schedule) => $this->assignmentIdentity($schedule))
                ->unique()
                ->values();

            if ($identities->count() < 2) {
                continue;
            }

            $result['officer_mismatches']++;
            $protectedSchedules = $pairSchedules->filter(
                fn (JadwalPakan $schedule) => ! $this->isSafeToReassign($schedule, $loggedScheduleIds)
            );
            $protectedIdentities = $protectedSchedules
                ->map(fn (JadwalPakan $schedule) => $this->assignmentIdentity($schedule))
                ->unique()
                ->values();

            if ($protectedIdentities->count() > 1) {
                $result['officer_pairs_protected']++;
                continue;
            }

            $anchor = $protectedSchedules->first();
            if ($anchor === null) {
                $morning = $pairSchedules->first(
                    fn (JadwalPakan $schedule) => JadwalPakan::normalizeSession($schedule->sesi)
                        === JadwalPakan::SESSION_PAGI
                );
                $anchor = $morning !== null
                    && $this->assignmentIdentity($morning) !== 'unassigned'
                    ? $morning
                    : ($pairSchedules->first(
                        fn (JadwalPakan $schedule) => $this->assignmentIdentity($schedule) !== 'unassigned'
                    ) ?? $morning ?? $pairSchedules->first());
            }

            $anchorIdentity = $this->assignmentIdentity($anchor);
            $cannotRepair = $anchorIdentity === 'unassigned'
                && $pairSchedules->contains(
                    fn (JadwalPakan $schedule) => $this->assignmentIdentity($schedule) !== 'unassigned'
                );
            $schedulesToUpdate = $pairSchedules->filter(
                fn (JadwalPakan $schedule) => $this->assignmentIdentity($schedule) !== $anchorIdentity
            );

            if ($cannotRepair || $schedulesToUpdate->contains(
                fn (JadwalPakan $schedule) => ! $this->isSafeToReassign($schedule, $loggedScheduleIds)
            )) {
                $result['officer_pairs_protected']++;
                continue;
            }

            $result['officer_pairs_repairable']++;
            if (! $applyRepairs) {
                continue;
            }

            foreach ($schedulesToUpdate as $schedule) {
                $schedule->forceFill([
                    'user_id' => $anchor->user_id,
                    'petugas' => $anchor->petugas,
                ])->save();
                $result['updated_schedules']++;
            }
            $result['repaired_pairs']++;
        }

        return $result;
    }

    private function assignmentIdentity(JadwalPakan $schedule): string
    {
        if ($schedule->user_id !== null) {
            return 'user:'.(int) $schedule->user_id;
        }

        $name = strtolower(trim((string) $schedule->petugas));

        return $name === '' ? 'unassigned' : 'name:'.$name;
    }

    private function isSafeToReassign(JadwalPakan $schedule, array $loggedScheduleIds): bool
    {
        if ($schedule->status !== 'Pending') {
            return false;
        }
        if ($schedule->izinPetugas !== null) {
            return false;
        }

        return $schedule->checkpoint_at === null
            && $schedule->reported_at === null
            && $schedule->catatan_petugas === null
            && $schedule->bukti_foto === null
            && $schedule->bukti_fotos === null
            && $schedule->latitude === null
            && $schedule->longitude === null
            && $schedule->pakan_id === null
            && $schedule->jumlah_pakan === null
            && ! in_array($schedule->id, $loggedScheduleIds);
    }

    private function replaceableDraftIds(Collection $periodSchedules): Collection
    {
        $schedulesByAnimalDay = $periodSchedules->groupBy(
            fn (JadwalPakan $schedule) => $schedule->tanggal_tugas.':'.$schedule->satwa_id
        );
        $pendingIds = $periodSchedules
            ->where('status', 'Pending')
            ->pluck('id');
        $loggedScheduleIds = PakanLog::query()
            ->whereIn('jadwal_pakan_id', $pendingIds)
            ->pluck('jadwal_pakan_id')
            ->all();

        return $periodSchedules
            ->where('status', 'Pending')
            ->filter(function (JadwalPakan $schedule) use ($loggedScheduleIds, $schedulesByAnimalDay): bool {
                $hasProgress = $schedule->checkpoint_at !== null
                    || $schedule->reported_at !== null
                    || $schedule->catatan_petugas !== null
                    || $schedule->bukti_foto !== null
                    || $schedule->bukti_fotos !== null
                    || $schedule->latitude !== null
                    || $schedule->longitude !== null
                    || $schedule->pakan_id !== null
                    || $schedule->jumlah_pakan !== null
                    || $schedule->izinPetugas !== null
                    || in_array($schedule->id, $loggedScheduleIds);

                if ($hasProgress) {
                    return false;
                }

                $session = JadwalPakan::normalizeSession($schedule->sesi);
                if ($session === null) {
                    return false;
                }

                $siblingSession = $session === JadwalPakan::SESSION_PAGI
                    ? JadwalPakan::SESSION_SORE
                    : JadwalPakan::SESSION_PAGI;
                $pairKey = $schedule->tanggal_tugas.':'.$schedule->satwa_id;

                return $schedulesByAnimalDay
                    ->get($pairKey, collect())
                    ->contains(fn (JadwalPakan $candidate) => $candidate->id !== $schedule->id
                        && JadwalPakan::normalizeSession($candidate->sesi) === $siblingSession);
            })
            ->pluck('id')
            ->values();
    }

    private function normalizeSessions(?array $sessions): array
    {
        $sessions ??= array_keys(JadwalPakan::SESSIONS);
        $normalized = [];

        foreach ($sessions as $session) {
            $normalizedSession = is_string($session)
                ? JadwalPakan::normalizeSession($session)
                : null;
            if ($normalizedSession === null) {
                throw new InvalidArgumentException('Pilih sesi Pagi, Sore, atau keduanya.');
            }

            $normalized[$normalizedSession] = true;
        }

        if ($normalized === []) {
            throw new InvalidArgumentException('Pilih setidaknya satu sesi jadwal.');
        }

        return array_values(array_filter(
            array_keys(JadwalPakan::SESSIONS),
            fn (string $session) => isset($normalized[$session])
        ));
    }

    private function previewError(string $message): array
    {
        return [
            'animals' => 0,
            'days' => 0,
            'sessions' => 0,
            'planned' => 0,
            'existing' => 0,
            'matching_existing' => 0,
            'new_tasks' => 0,
            'replaced' => 0,
            'officer_mismatches' => 0,
            'officer_pairs_repairable' => 0,
            'officer_pairs_protected' => 0,
            'error' => $message,
        ];
    }
}
