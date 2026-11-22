<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pakan_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pakan_id')->nullable()->constrained('pakans')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('jadwal_pakan_id')->nullable()->constrained('jadwal_pakan')->nullOnDelete();
            $table->string('nama_pakan');
            $table->string('satuan', 50);
            $table->decimal('jumlah_berkurang', 12, 2);
            $table->decimal('sisa_stok_setelah', 12, 2);
            $table->string('nama_petugas');
            $table->string('nama_satwa')->nullable();
            $table->string('nama_kandang')->nullable();
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pakan_logs');
    }
};
