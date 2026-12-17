<?php

namespace App\Http\Controllers;

use App\Models\Satwa;
use App\Models\SatwaKematian;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class SatwaKematianController extends Controller
{
    public function store(Request $request, Satwa $satwa)
    {
        $validated = $request->validate([
            'terjadi_at' => 'required|date_format:Y-m-d\TH:i',
            'jumlah_ekor' => 'required|integer|min:1',
            'penyebab' => 'required|string|max:2000',
            'dokumentasi' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:5120',
        ]);
        if (Carbon::createFromFormat('Y-m-d\TH:i', $validated['terjadi_at'], 'Asia/Makassar')->isFuture()) {
            throw ValidationException::withMessages([
                'terjadi_at' => 'Waktu kejadian tidak boleh berada di masa depan.',
            ]);
        }
        $storedPath = null;

        try {
            if ($request->hasFile('dokumentasi')) {
                $storedPath = $request->file('dokumentasi')->store('kematian_satwa', 'local');
                if ($storedPath === false) {
                    $storedPath = null;
                    throw new RuntimeException('Dokumentasi kematian gagal disimpan.');
                }
            }

            DB::transaction(function () use ($satwa, $validated, $storedPath, $request): void {
                $lockedSatwa = Satwa::query()->lockForUpdate()->findOrFail($satwa->id);
                $jumlahEkorMati = (int) $validated['jumlah_ekor'];

                if (! $lockedSatwa->is_active || $jumlahEkorMati > $lockedSatwa->jumlah_ekor) {
                    throw ValidationException::withMessages([
                        'jumlah_ekor' => 'Jumlah yang dicatat melebihi satwa aktif yang tersedia.',
                    ]);
                }

                SatwaKematian::create([
                    'satwa_id' => $lockedSatwa->id,
                    'terjadi_at' => Carbon::createFromFormat('Y-m-d\TH:i', $validated['terjadi_at'], 'Asia/Makassar'),
                    'penyebab' => $validated['penyebab'],
                    'jumlah_ekor' => $jumlahEkorMati,
                    'dilaporkan_oleh' => $request->user()->name,
                    'user_id' => $request->user()->id,
                    'dokumentasi' => $storedPath,
                ]);

                $sisaEkor = (int) $lockedSatwa->jumlah_ekor - $jumlahEkorMati;
                $lockedSatwa->forceFill([
                    'jumlah_ekor' => $sisaEkor,
                    'is_active' => $sisaEkor > 0,
                ])->save();
            });
        } catch (Throwable $exception) {
            if ($storedPath !== null && ! Storage::disk('local')->delete($storedPath)) {
                report(new RuntimeException('Dokumentasi kematian gagal dibersihkan setelah pencatatan tidak tersimpan.'));
            }

            throw $exception;
        }

        return redirect()
            ->route('satwa.index')
            ->with('success', 'Kematian satwa berhasil dicatat; riwayat jadwal dan laporan tetap tersimpan.');
    }

    public function downloadDocumentation(SatwaKematian $kematian)
    {
        abort_unless($kematian->dokumentasi && Storage::disk('local')->exists($kematian->dokumentasi), 404);

        return Storage::disk('local')->download($kematian->dokumentasi);
    }
}
