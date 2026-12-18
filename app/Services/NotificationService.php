<?php

namespace App\Services;

use App\Models\Notifikasi;
use App\Models\TitikSumberAir;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Schema;

class NotificationService
{
    /**
     * Buat notifikasi peringatan otomatis (dipanggil PBI-04 saat status Tidak Layak).
     *
     * @param  array<string, mixed>  $payload
     */
    public function createNotification(array $payload): ?Notifikasi
    {
        $status = (string) ($payload['status'] ?? '');
        if ($status !== 'Tidak Layak') {
            return null;
        }

        $titikAirId = (int) ($payload['titik_air_id'] ?? $payload['water_point_id'] ?? 0);
        if ($titikAirId <= 0) {
            return null;
        }

        $pengukuranId = $payload['pengukuran_id'] ?? $payload['measurement_id'] ?? null;
        $pengukuranId = is_numeric($pengukuranId) && (int) $pengukuranId > 0 ? (int) $pengukuranId : null;

        $catatan = trim((string) ($payload['catatan'] ?? ''));
        $pesan = trim((string) ($payload['pesan'] ?? ''));

        if ($pesan === '') {
            $pesan = $this->buildWarningMessage($titikAirId, $catatan);
        }

        $attributes = [
            'titik_air_id' => $titikAirId,
            'pengukuran_id' => $pengukuranId,
            'status' => $status,
            'pesan' => $pesan,
            'is_read' => false,
            'read_at' => null,
        ];

        if ($pengukuranId !== null) {
            return Notifikasi::firstOrCreate(
                ['pengukuran_id' => $pengukuranId],
                $attributes
            );
        }

        return Notifikasi::create($attributes);
    }

    /**
     * Ambil daftar notifikasi dengan filter status baca (is_read).
     */
    public function listNotifications(mixed $isRead = null, int $perPage = 15): LengthAwarePaginator
    {
        $safePerPage = max(1, min($perPage, 50));

        return Notifikasi::with(['titikAir', 'pengukuran'])
            ->filterReadStatus($isRead)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($safePerPage)
            ->withQueryString();
    }

    /**
     * Hitung jumlah notifikasi yang belum dibaca.
     */
    public function unreadCount(): int
    {
        if (! Schema::hasTable('notifikasi')) {
            return 0;
        }

        return Notifikasi::unread()->count();
    }

    /**
     * Tandai satu notifikasi sebagai sudah dibaca.
     */
    public function markAsRead(int $id): Notifikasi
    {
        $notifikasi = Notifikasi::findOrFail($id);

        return $notifikasi->markAsRead();
    }

    /**
     * Tandai seluruh notifikasi yang belum dibaca sebagai telah dibaca.
     */
    public function markAllAsRead(): int
    {
        return Notifikasi::unread()->update([
            'is_read' => true,
            'read_at' => now(),
        ]);
    }

    private function buildWarningMessage(int $titikAirId, string $catatan): string
    {
        $titik = TitikSumberAir::find($titikAirId);

        if ($titik) {
            $kode = $titik->kode_titik ? "{$titik->kode_titik} " : '';
            $wilayah = $titik->wilayah ? ", {$titik->wilayah}" : '';
            $prefix = "Peringatan: Titik {$kode}({$titik->nama}{$wilayah}) berstatus Tidak Layak.";
        } else {
            $prefix = "Peringatan: Titik sumber air #{$titikAirId} berstatus Tidak Layak.";
        }

        return $catatan !== '' ? "{$prefix} {$catatan}" : $prefix;
    }
}
