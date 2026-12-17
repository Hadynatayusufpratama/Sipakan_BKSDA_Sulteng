<?php

namespace App\Http\Controllers;

use App\Models\IzinPetugas;
use App\Models\JadwalPakan;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class IzinPetugasController extends Controller
{
    public function index()
    {
        $izinList = IzinPetugas::query()
            ->with(['jadwalPakan.satwa', 'user', 'ditinjauOleh'])
            ->orderByRaw("CASE status WHEN 'menunggu' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('admin.izin.index', compact('izinList'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'jadwal_pakan_id' => 'required|integer|exists:jadwal_pakan,id',
            'jenis_izin' => 'required|in:sakit,dinas_luar,cuti,izin_lainnya',
            'alasan' => 'required|string|max:2000',
            'bukti_dokumen' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:5120',
        ]);
        $user = $request->user();
        $storedPath = null;
        $previousPath = null;

        try {
            if ($request->hasFile('bukti_dokumen')) {
                $storedPath = $request->file('bukti_dokumen')->store('izin_petugas', 'local');
                if ($storedPath === false) {
                    $storedPath = null;
                    throw new RuntimeException('Dokumen izin gagal disimpan.');
                }
            }

            $previousPath = DB::transaction(function () use ($validated, $user, $storedPath): ?string {
                $previousPath = null;
                $schedule = JadwalPakan::query()
                    ->where('user_id', $user->id)
                    ->lockForUpdate()
                    ->find($validated['jadwal_pakan_id']);

                if (! $schedule || $schedule->status !== 'Pending' || $schedule->hasApprovedLeave()) {
                    throw ValidationException::withMessages([
                        'jadwal_pakan_id' => 'Izin hanya dapat dicatat untuk jadwal aktif milik Anda yang belum selesai dan belum disetujui izinnya.',
                    ]);
                }

                $existing = IzinPetugas::query()
                    ->where('jadwal_pakan_id', $schedule->id)
                    ->lockForUpdate()
                    ->first();

                if ($existing && $existing->status !== IzinPetugas::STATUS_REJECTED) {
                    throw ValidationException::withMessages([
                        'jadwal_pakan_id' => 'Pengajuan izin untuk jadwal ini sudah tercatat.',
                    ]);
                }

                $values = [
                    'user_id' => $user->id,
                    'nama_petugas' => $user->name,
                    'jenis_izin' => $validated['jenis_izin'],
                    'alasan' => $validated['alasan'],
                    'bukti_dokumen' => $storedPath ?? $existing?->bukti_dokumen,
                    'status' => IzinPetugas::STATUS_PENDING,
                    'ditinjau_oleh' => null,
                    'ditinjau_at' => null,
                    'catatan_admin' => null,
                ];

                if ($existing) {
                    $previousPath = $existing->bukti_dokumen;
                    $existing->update($values);
                } else {
                    $existing = IzinPetugas::create([
                        'jadwal_pakan_id' => $schedule->id,
                        ...$values,
                    ]);
                }

                return $previousPath;
            });
        } catch (Throwable $exception) {
            if ($storedPath !== null && ! Storage::disk('local')->delete($storedPath)) {
                report(new RuntimeException('Dokumen izin gagal dibersihkan setelah pengajuan tidak tersimpan.'));
            }

            throw $exception;
        }

        if ($previousPath && $previousPath !== $storedPath && ! Storage::disk('local')->delete($previousPath)) {
            report(new RuntimeException('Dokumen izin sebelumnya tidak dapat dihapus setelah pengajuan diperbarui.'));
        }

        return redirect()
            ->route('petugas.dashboard', ['tab' => 'tugas'])
            ->with('success', 'Pengajuan izin berhasil dicatat dan menunggu persetujuan Admin.');
    }

    public function review(Request $request, IzinPetugas $izin)
    {
        $validated = $request->validate([
            'status' => 'required|in:disetujui,ditolak',
            'catatan_admin' => 'nullable|string|max:1000',
        ]);

        DB::transaction(function () use ($izin, $validated, $request): void {
            $lockedIzin = IzinPetugas::query()->lockForUpdate()->findOrFail($izin->id);
            $schedule = $lockedIzin->jadwalPakan()
                ->lockForUpdate()
                ->first();

            if ($lockedIzin->status !== IzinPetugas::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'status' => 'Pengajuan ini sudah pernah ditinjau.',
                ]);
            }

            if ($validated['status'] === IzinPetugas::STATUS_APPROVED
                && (! $schedule || $schedule->status !== 'Pending')) {
                throw ValidationException::withMessages([
                    'status' => 'Izin hanya dapat disetujui jika jadwal terkait masih belum selesai.',
                ]);
            }

            $lockedIzin->update([
                'status' => $validated['status'],
                'ditinjau_oleh' => $request->user()->id,
                'ditinjau_at' => Carbon::now('Asia/Makassar'),
                'catatan_admin' => $validated['catatan_admin'] ?? null,
            ]);
        });

        return redirect()
            ->route('admin.izin.index')
            ->with('success', 'Status izin berhasil diperbarui.');
    }

    public function downloadEvidence(IzinPetugas $izin)
    {
        abort_unless($izin->bukti_dokumen && Storage::disk('local')->exists($izin->bukti_dokumen), 404);

        return Storage::disk('local')->download($izin->bukti_dokumen);
    }
}
