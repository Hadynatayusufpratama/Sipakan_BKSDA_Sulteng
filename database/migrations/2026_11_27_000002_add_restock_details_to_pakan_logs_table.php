<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pakan_logs', function (Blueprint $table) {
            $table->string('jenis_transaksi', 20)->default('pengurangan');
            $table->decimal('jumlah_masuk', 12, 2)->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('pakan_logs', function (Blueprint $table) {
            $table->dropColumn(['jenis_transaksi', 'jumlah_masuk']);
        });
    }
};
