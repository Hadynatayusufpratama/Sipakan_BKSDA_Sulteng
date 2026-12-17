<?php

use App\Models\Pakan;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('pakans')->select('id', 'satuan')->get() as $pakan) {
            $satuan = Pakan::normalizeUnit($pakan->satuan);
            if ($satuan !== $pakan->satuan) {
                DB::table('pakans')->where('id', $pakan->id)->update(['satuan' => $satuan]);
            }
        }

        foreach (DB::table('pakan_logs')->select('id', 'satuan')->get() as $log) {
            $satuan = Pakan::normalizeUnit($log->satuan);
            if ($satuan !== $log->satuan) {
                DB::table('pakan_logs')->where('id', $log->id)->update(['satuan' => $satuan]);
            }
        }
    }

    public function down(): void
    {
        // Unit normalization preserves quantities and cannot be reversed without restoring the original labels.
    }
};
