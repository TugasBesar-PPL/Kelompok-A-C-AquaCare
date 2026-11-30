<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Pembuatan tabel laporan ditangani oleh migration
     * 2026_11_20_000000 agar riwayat migration lama tetap kompatibel.
     */
    public function up(): void
    {
        // Tidak membuat tabel di sini karena 2026_11_20_000000 membuatnya.
    }

    public function down(): void
    {
        // Tabel dikelola oleh migration 2026_11_20_000000.
    }
};
