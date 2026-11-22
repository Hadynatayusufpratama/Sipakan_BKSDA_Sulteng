<?php

namespace App\Http\Controllers;

use App\Models\Pakan;
use App\Models\PakanLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminPakanController extends Controller
{
    public function index()
    {
        $pakans = Pakan::query()->orderBy('nama_pakan')->get();
        $pakansMenipis = $pakans->filter(fn (Pakan $pakan) => $pakan->isLowStock());
        $pakanLogs = PakanLog::query()
            ->with(['pakan', 'user', 'jadwalPakan'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('pakan.index', compact('pakans', 'pakansMenipis', 'pakanLogs'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_pakan' => 'required|string|max:255',
            'satuan' => 'required|string|max:50',
            'jumlah_stok' => 'required|numeric|min:0|decimal:0,2',
            'batas_minimum' => 'required|numeric|min:0|decimal:0,2',
        ]);

        Pakan::create($validated);

        return redirect()->route('admin.pakan.index')->with('success', 'Data stok pakan berhasil ditambahkan.');
    }

    public function update(Request $request, Pakan $pakan)
    {
        $validated = $request->validate([
            'nama_pakan' => 'required|string|max:255',
            'satuan' => 'required|string|max:50',
            'batas_minimum' => 'required|numeric|min:0|decimal:0,2',
        ]);

        $pakan->update($validated);

        return redirect()->route('admin.pakan.index')->with('success', 'Data pakan berhasil diperbarui.');
    }

    public function restock(Request $request, Pakan $pakan)
    {
        $validated = $request->validate([
            'jumlah_masuk' => 'required|numeric|min:0.01|decimal:0,2',
        ]);

        DB::transaction(function () use ($pakan, $validated) {
            $lockedPakan = Pakan::query()->lockForUpdate()->findOrFail($pakan->id);
            $stokDalamSatuanTerkecil = (int) round((float) $lockedPakan->jumlah_stok * 100);
            $stokMasukDalamSatuanTerkecil = (int) round((float) $validated['jumlah_masuk'] * 100);

            $lockedPakan->jumlah_stok = number_format(
                ($stokDalamSatuanTerkecil + $stokMasukDalamSatuanTerkecil) / 100,
                2,
                '.',
                ''
            );
            $lockedPakan->save();
        });

        return redirect()->route('admin.pakan.index')->with('success', 'Stok pakan berhasil ditambahkan.');
    }
}
