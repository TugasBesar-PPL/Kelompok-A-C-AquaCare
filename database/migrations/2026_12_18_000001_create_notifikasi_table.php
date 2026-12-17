<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('notifikasi', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('titik_air_id');
            $table->unsignedBigInteger('pengukuran_id')->nullable();
            $table->string('status', 50)->default('Tidak Layak');
            $table->text('pesan');
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->foreign('titik_air_id')
                ->references('titik_air_id')
                ->on('titik_sumber_air')
                ->onDelete('cascade');

            $table->foreign('pengukuran_id')
                ->references('pengukuran_id')
                ->on('pengukuran_kualitas_air')
                ->onDelete('set null');

            $table->index(['is_read', 'created_at']);
            $table->unique('pengukuran_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifikasi');
    }
};
