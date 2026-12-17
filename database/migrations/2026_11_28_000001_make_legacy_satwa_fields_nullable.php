<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('satwa', function (Blueprint $table) {
            $table->string('kandang')->nullable()->change();
            $table->string('status')->nullable()->default(null)->change();
        });
    }

    public function down(): void
    {
        DB::table('satwa')->whereNull('kandang')->update(['kandang' => '']);
        DB::table('satwa')->whereNull('status')->update(['status' => 'Dalam pemantauan']);

        Schema::table('satwa', function (Blueprint $table) {
            $table->string('kandang')->nullable(false)->change();
            $table->string('status')->nullable(false)->default('Dalam pemantauan')->change();
        });
    }
};
