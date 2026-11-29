<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('laporan_masalah_air', 'kode_laporan')) {
            Schema::table('laporan_masalah_air', function (Blueprint $table) {
                $table->string('kode_laporan')->nullable()->unique();
            });
        }

        if (! Schema::hasColumn('laporan_masalah_air', 'latitude')) {
            Schema::table('laporan_masalah_air', function (Blueprint $table) {
                $table->decimal('latitude', 10, 7)->nullable();
            });
        }

        if (! Schema::hasColumn('laporan_masalah_air', 'longitude')) {
            Schema::table('laporan_masalah_air', function (Blueprint $table) {
                $table->decimal('longitude', 10, 7)->nullable();
            });
        }

        Schema::table('laporan_masalah_air', function (Blueprint $table) {
            $table->string('foto_laporan')->nullable()->change();
        });

        DB::table('laporan_masalah_air')
            ->whereNull('kode_laporan')
            ->orderBy('laporan_id')
            ->each(function (object $report): void {
                $number = (int) $report->laporan_id;

                do {
                    $code = 'LP-'.str_pad((string) $number, 4, '0', STR_PAD_LEFT);
                    $number++;
                } while (DB::table('laporan_masalah_air')->where('kode_laporan', $code)->exists());

                DB::table('laporan_masalah_air')
                    ->where('laporan_id', $report->laporan_id)
                    ->update(['kode_laporan' => $code]);
            });
    }

    public function down(): void
    {
        $columns = array_values(array_filter(
            ['kode_laporan', 'latitude', 'longitude'],
            fn (string $column): bool => Schema::hasColumn('laporan_masalah_air', $column),
        ));

        if ($columns !== []) {
            Schema::table('laporan_masalah_air', function (Blueprint $table) use ($columns) {
                $table->dropColumn($columns);
            });
        }
    }
};
