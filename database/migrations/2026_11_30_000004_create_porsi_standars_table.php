<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('porsi_standars', function (Blueprint $table) {
            $table->id();
            $table->foreignId('satwa_id')->constrained('satwa')->cascadeOnDelete();
            $table->foreignId('pakan_id')->constrained('pakans')->cascadeOnDelete();
            $table->string('sesi', 20);
            $table->decimal('jumlah', 12, 2);
            $table->timestamps();

            $table->unique(['satwa_id', 'pakan_id', 'sesi']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('porsi_standars');
    }
};
