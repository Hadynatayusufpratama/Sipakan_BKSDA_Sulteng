<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jadwal_pakan', function (Blueprint $table) {
            $table->enum('sesi', ['Pagi', 'Sore'])->default('Pagi')->after('tanggal_tugas');
        });
    }

    public function down(): void
    {
        Schema::table('jadwal_pakan', function (Blueprint $table) {
            $table->dropColumn('sesi');
        });
    }
};
