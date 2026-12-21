<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function __construct(private readonly NotificationService $notificationService) {}

    /**
     * Daftar notifikasi peringatan air tidak layak (PBI-11).
     */
    public function index(Request $request): JsonResponse|View
    {
        $isRead = $request->query('is_read');
        $perPage = (int) $request->query('per_page', 15);
        $notifications = $this->notificationService->listNotifications($isRead, $perPage);
        $unreadCount = $this->notificationService->unreadCount();

        if ($request->expectsJson()) {
            return response()->json([
                'data' => $notifications->getCollection()
                    ->map(fn (Notifikasi $item): array => $this->formatNotification($item))
                    ->values(),
                'unread_count' => $unreadCount,
                'meta' => [
                    'current_page' => $notifications->currentPage(),
                    'last_page' => $notifications->lastPage(),
                    'per_page' => $notifications->perPage(),
                    'total' => $notifications->total(),
                ],
            ]);
        }

        return view('notifications.index', [
            'notifications' => $notifications,
            'unreadCount' => $unreadCount,
            'totalCount' => Notifikasi::count(),
            'selectedIsRead' => $isRead,
        ]);
    }

    /**
     * Tandai satu notifikasi telah dibaca (PATCH /notifications/{id}/read).
     */
    public function markAsRead(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $notifikasi = $this->notificationService->markAsRead($id);
        $notifikasi->loadMissing('titikAir');

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'data' => $this->formatNotification($notifikasi),
                'unread_count' => $this->notificationService->unreadCount(),
            ]);
        }

        return back()->with('success', 'Notifikasi berhasil ditandai telah dibaca.');
    }

    /**
     * Tandai semua notifikasi yang belum dibaca sebagai telah dibaca.
     */
    public function markAllAsRead(Request $request): JsonResponse|RedirectResponse
    {
        $updated = $this->notificationService->markAllAsRead();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'updated' => $updated,
                'unread_count' => 0,
            ]);
        }

        return back()->with('success', $updated > 0
            ? "{$updated} notifikasi ditandai telah dibaca."
            : 'Semua notifikasi sudah berstatus dibaca.');
    }

    /**
     * Format satu item notifikasi sesuai kontrak JSON PBI-11.
     *
     * @return array<string, mixed>
     */
    private function formatNotification(Notifikasi $item): array
    {
        return [
            'id' => $item->id,
            'water_point_id' => $item->titik_air_id,
            'measurement_id' => $item->pengukuran_id,
            'status' => $item->status,
            'pesan' => $item->pesan,
            'is_read' => (bool) $item->is_read,
            'read_at' => $item->read_at?->toIso8601String(),
            'created_at' => $item->created_at?->toIso8601String(),
            'titik_air' => $item->titikAir ? [
                'titik_air_id' => $item->titikAir->titik_air_id,
                'kode_titik' => $item->titikAir->kode_titik,
                'nama' => $item->titikAir->nama,
                'wilayah' => $item->titikAir->wilayah,
            ] : null,
        ];
    }
}
