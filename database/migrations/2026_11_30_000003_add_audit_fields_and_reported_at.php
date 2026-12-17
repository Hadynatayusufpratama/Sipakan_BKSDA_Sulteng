<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pakan_logs', function (Blueprint $table) {
            $table->string('sumber')->nullable();
            $table->text('catatan')->nullable();
            $table->string('sesi', 20)->nullable();
            $table->timestamp('verified_at')->nullable();
        });

        Schema::table('jadwal_pakan', function (Blueprint $table) {
            $table->timestamp('reported_at')->nullable()->index();
        });

        DB::table('jadwal_pakan')
            ->where('status', 'Selesai')
            ->whereNull('reported_at')
            ->update(['reported_at' => DB::raw('updated_at')]);

        DB::table('pakan_logs')
            ->whereNull('verified_at')
            ->update(['verified_at' => DB::raw('created_at')]);
    }

    public function down(): void
    {
        Schema::table('jadwal_pakan', function (Blueprint $table) {
            $table->dropIndex(['reported_at']);
            $table->dropColumn('reported_at');
        });

        Schema::table('pakan_logs', function (Blueprint $table) {
            $table->dropColumn(['sumber', 'catatan', 'sesi', 'verified_at']);
        });
    }
};
