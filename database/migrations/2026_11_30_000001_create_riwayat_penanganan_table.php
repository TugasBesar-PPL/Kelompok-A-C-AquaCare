<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('laporan_masalah_air') || Schema::hasTable('riwayat_penanganan')) {
            return;
        }

        Schema::create('riwayat_penanganan', function (Blueprint $table) {
            $table->id('penanganan_id');
            $table->foreignId('laporan_id')->constrained('laporan_masalah_air', 'laporan_id')->cascadeOnDelete();
            $table->foreignId('petugas_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('tanggal_pembaruan')->useCurrent();
            $table->string('status_penanganan');
            $table->text('catatan');
            $table->string('foto_bukti')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        // This migration is a compatibility bridge and may have observed a
        // table created by an earlier migration. Keep shared history data.
    }
};
