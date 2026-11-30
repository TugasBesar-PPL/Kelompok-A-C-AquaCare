<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * PBI-01: Manajemen Data Titik Sumber Air
     * PBI-10: Peta Sebaran Titik Air
     */
    public function up(): void
    {
        Schema::create('titik_sumber_air', function (Blueprint $table) {
            $table->id('titik_air_id');
<<<<<<< Updated upstream
            $table->string('kode_titik')->unique();
            $table->string('nama');
            $table->string('jenis');
            $table->string('alamat');
            $table->string('wilayah');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('foto')->nullable();
            $table->string('status_terkini', 50)->default('Belum Diuji');
=======
            $table->string('kode_titik')->nullable()->unique(); // e.g. ST-01, ST-03
            $table->string('nama', 255); // e.g. Sumur Bor RW 03
            $table->string('jenis', 255); // Sumur Bor, Sumur Gali, Mata Air, PDAM, dll
            $table->string('alamat', 255);
            $table->string('wilayah', 255); // RW 01, RW 02, Sukamaju, dll
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('foto', 255)->nullable();
            $table->string('status_terkini', 50)->default('Belum Diuji'); // Layak, Waspada, Tidak Layak, Belum Diuji
>>>>>>> Stashed changes
            $table->timestamp('pengukuran_terakhir')->nullable();
            $table->timestamps();

            $table->index('wilayah');
            $table->index('status_terkini');
            $table->index('jenis');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('titik_sumber_air');
    }
};
