<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        // Kolom autentikasi sudah dibuat di migration awal users.
    }

    public function down(): void
    {
        // Tidak menghapus kolom karena dikelola migration awal.
    }
};
