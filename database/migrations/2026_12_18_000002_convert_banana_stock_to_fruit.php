<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const FRUIT_PER_COMB = 10;

    public function up(): void
    {
        $bananaIds = DB::table('pakans')
            ->whereRaw('LOWER(nama_pakan) LIKE ?', ['%pisang%'])
            ->whereRaw('LOWER(satuan) = ?', ['sisir'])
            ->pluck('id');

        if ($bananaIds->isEmpty()) {
            return;
        }

        foreach ($bananaIds as $pakanId) {
            DB::table('pakans')
                ->where('id', $pakanId)
                ->update([
                    'satuan' => 'buah',
                    'jumlah_stok' => DB::raw('jumlah_stok * '.self::FRUIT_PER_COMB),
                    'batas_minimum' => DB::raw('batas_minimum * '.self::FRUIT_PER_COMB),
                ]);
        }

        $conversionNote = " Konversi historis: 1 sisir = 10 buah.";
        $driver = DB::connection()->getDriverName();
        $appendNote = $driver === 'sqlite'
            ? "TRIM(COALESCE(catatan, '') || '".$conversionNote."')"
            : "TRIM(CONCAT(COALESCE(catatan, ''), '".$conversionNote."'))";

        DB::table('pakan_logs')
            ->where(function ($query) use ($bananaIds) {
                $query->whereIn('pakan_id', $bananaIds)
                    ->orWhereRaw('LOWER(nama_pakan) LIKE ?', ['%pisang%']);
            })
            ->whereRaw('LOWER(satuan) = ?', ['sisir'])
            ->update([
                'satuan' => 'buah',
                'jumlah_berkurang' => DB::raw('jumlah_berkurang * '.self::FRUIT_PER_COMB),
                'jumlah_masuk' => DB::raw('jumlah_masuk * '.self::FRUIT_PER_COMB),
                'sisa_stok_setelah' => DB::raw('sisa_stok_setelah * '.self::FRUIT_PER_COMB),
                'catatan' => DB::raw($appendNote),
            ]);

        if (\Illuminate\Support\Facades\Schema::hasTable('porsi_standars')) {
            DB::table('porsi_standars')
                ->whereIn('pakan_id', $bananaIds)
                ->update(['jumlah' => DB::raw('jumlah * '.self::FRUIT_PER_COMB)]);
        }

        DB::table('jadwal_pakan')
            ->whereIn('pakan_id', $bananaIds)
            ->whereNotNull('jumlah_pakan')
            ->update(['jumlah_pakan' => DB::raw('jumlah_pakan * '.self::FRUIT_PER_COMB)]);
    }

    public function down(): void
    {
        // Converted stock and subsequent fruit-level movements cannot be safely distinguished for rollback.
    }
};
