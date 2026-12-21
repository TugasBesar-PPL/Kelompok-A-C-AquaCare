<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('laporan_masalah_air', function (Blueprint $table) {
            if (! Schema::hasColumn('laporan_masalah_air', 'batas_waktu_sla')) {
                $table->timestamp('batas_waktu_sla')->nullable();
            }
            if (! Schema::hasColumn('laporan_masalah_air', 'status_sla')) {
                $table->string('status_sla', 20)->nullable();
            }
            if (! Schema::hasColumn('laporan_masalah_air', 'skor_urgensi')) {
                $table->integer('skor_urgensi')->default(0);
            }
            if (! Schema::hasColumn('laporan_masalah_air', 'alasan_eskalasi')) {
                $table->text('alasan_eskalasi')->nullable();
            }
            if (! Schema::hasColumn('laporan_masalah_air', 'parent_laporan_id')) {
                $table->foreignId('parent_laporan_id')
                    ->nullable()
                    ->constrained('laporan_masalah_air', 'laporan_id')
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('laporan_masalah_air', 'is_duplikat')) {
                $table->boolean('is_duplikat')->default(false);
            }
        });
    }

    public function down(): void
    {
        Schema::table('laporan_masalah_air', function (Blueprint $table) {
            if (Schema::hasColumn('laporan_masalah_air', 'parent_laporan_id')) {
                $table->dropConstrainedForeignId('parent_laporan_id');
            }
            $columns = array_values(array_filter(
                ['batas_waktu_sla', 'status_sla', 'skor_urgensi', 'alasan_eskalasi', 'is_duplikat'],
                fn (string $col) => Schema::hasColumn('laporan_masalah_air', $col)
            ));
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
