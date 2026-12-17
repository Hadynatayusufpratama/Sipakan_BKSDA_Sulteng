<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('satwa', 'asal_usul_satwa')) {
            Schema::table('satwa', function (Blueprint $table) {
                $table->text('asal_usul_satwa')->nullable();
            });
        }

        if (! Schema::hasColumn('satwa', 'berat_kg')) {
            Schema::table('satwa', function (Blueprint $table) {
                $table->decimal('berat_kg', 10, 2)->nullable();
            });
        }

        foreach ([
            'bukti_dokumen' => fn (Blueprint $table) => $table->string('bukti_dokumen')->nullable(),
            'berat_satwa_kg' => fn (Blueprint $table) => $table->decimal('berat_satwa_kg', 10, 2)->nullable(),
            'porsi_rekomendasi' => fn (Blueprint $table) => $table->decimal('porsi_rekomendasi', 12, 2)->nullable(),
        ] as $column => $addColumn) {
            if (! Schema::hasColumn('jadwal_pakan', $column)) {
                Schema::table('jadwal_pakan', $addColumn);
            }
        }

        foreach (['berat_satwa_kg', 'porsi_rekomendasi'] as $column) {
            if (! Schema::hasColumn('pakan_logs', $column)) {
                Schema::table('pakan_logs', function (Blueprint $table) use ($column) {
                    $table->decimal($column, $column === 'berat_satwa_kg' ? 10 : 12, 2)->nullable();
                });
            }
        }

        if (! Schema::hasTable('izin_petugas')) {
            Schema::create('izin_petugas', function (Blueprint $table) {
                $table->id();
                $table->foreignId('jadwal_pakan_id')->nullable()->unique()->constrained('jadwal_pakan')->nullOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('nama_petugas');
                $table->string('jenis_izin', 60);
                $table->text('alasan');
                $table->string('bukti_dokumen')->nullable();
                $table->string('status', 20)->default('menunggu')->index();
                $table->foreignId('ditinjau_oleh')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('ditinjau_at')->nullable();
                $table->text('catatan_admin')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('satwa_kematian')) {
            Schema::create('satwa_kematian', function (Blueprint $table) {
                $table->id();
                $table->foreignId('satwa_id')->constrained('satwa')->restrictOnDelete();
                $table->timestamp('terjadi_at');
                $table->text('penyebab');
                $table->unsignedInteger('jumlah_ekor')->default(1);
                $table->string('dilaporkan_oleh');
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('dokumentasi')->nullable();
                $table->timestamps();
                $table->index(['satwa_id', 'terjadi_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('satwa_kematian');
        Schema::dropIfExists('izin_petugas');

        foreach (['bukti_dokumen', 'berat_satwa_kg', 'porsi_rekomendasi'] as $column) {
            if (Schema::hasColumn('jadwal_pakan', $column)) {
                Schema::table('jadwal_pakan', function (Blueprint $table) use ($column) {
                    $table->dropColumn($column);
                });
            }
        }

        foreach (['berat_satwa_kg', 'porsi_rekomendasi'] as $column) {
            if (Schema::hasColumn('pakan_logs', $column)) {
                Schema::table('pakan_logs', function (Blueprint $table) use ($column) {
                    $table->dropColumn($column);
                });
            }
        }

        foreach (['asal_usul_satwa', 'berat_kg'] as $column) {
            if (Schema::hasColumn('satwa', $column)) {
                Schema::table('satwa', function (Blueprint $table) use ($column) {
                    $table->dropColumn($column);
                });
            }
        }
    }
};
