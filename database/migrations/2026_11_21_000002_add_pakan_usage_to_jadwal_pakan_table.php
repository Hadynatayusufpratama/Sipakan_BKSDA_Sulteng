<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jadwal_pakan', function (Blueprint $table) {
            $table->foreignId('pakan_id')->nullable()->constrained('pakans')->nullOnDelete();
            $table->decimal('jumlah_pakan', 12, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('jadwal_pakan', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pakan_id');
            $table->dropColumn('jumlah_pakan');
        });
    }
};
