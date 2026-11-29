<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Tabel monitoring sudah dikelola oleh migration:
     * - 2026_11_06_000001_create_titik_sumber_air_table
     * - 2026_11_06_000005_create_pengukuran_kualitas_air_table
     * - 2026_11_14_162639_create_baku_mutu_parameter_table
     *
     * Migration ini dipertahankan untuk menjaga riwayat
     * migration, tetapi tidak membuat tabel kembali.
     */
    public function up(): void
    {
        // Tidak perlu membuat tabel kembali.
    }

    public function down(): void
    {
        // Tabel dikelola oleh migration masing-masing.
    }
};
