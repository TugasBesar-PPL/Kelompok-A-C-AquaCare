<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\LaporanMasalahAir;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class VerificationController extends Controller
{
    /**
     * PBI-07: Menampilkan daftar laporan yang menunggu verifikasi (GET /reports/verification)
     */
    public function index(Request $request)
    {
        $filters = $this->extractFilters($request, 'Menunggu');
        $status = $filters['status'];
        $query = $this->buildFilteredQuery($filters);

        $reports = $query->orderBy('tanggal_laporan', 'desc')->paginate(15)->withQueryString();

        // Data petugas aktif untuk dropdown penugasan (UC-11)
        $petugasAktif = User::where('role', 'petugas')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        // Semua petugas termasuk nonaktif untuk testing validasi Alur Alternatif A2
        $semuaPetugas = User::where('role', 'petugas')
            ->orderBy('name')
            ->get();

        $counts = $this->getStatusCounts();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => $reports->items(),
                'counts' => $counts,
            ]);
        }

        return view('reports.verification', compact('reports', 'petugasAktif', 'semuaPetugas', 'counts', 'status'));
    }

    /**
     * Detail satu laporan
     */
    public function show($id, Request $request)
    {
        $report = LaporanMasalahAir::with(['pelapor', 'titikAir', 'petugas', 'adminVerifikator', 'riwayatPenanganan'])
            ->where('laporan_id', $id)
            ->orWhere('kode_laporan', $id)
            ->firstOrFail();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => $report,
            ]);
        }

        return view('reports.show', [
            'report' => $report,
            'isResidentView' => false,
        ]);
    }

    /**
     * PBI-07: Memverifikasi (terima / tolak) dan menugaskan laporan (PATCH /reports/:id/verification)
     */
    public function update(Request $request, $id)
    {
        // Cari laporan berdasarkan primary key atau kode laporan
        $report = LaporanMasalahAir::where('laporan_id', $id)
            ->orWhere('kode_laporan', $id)
            ->firstOrFail();

        // Validasi input sesuai spesifikasi PBI-07
        $validated = $request->validate([
            'keputusan' => 'required|in:diterima,ditolak',
            'alasan_penolakan' => 'required_if:keputusan,ditolak|nullable|string|max:1000',
            'officer_id' => 'required_if:keputusan,diterima|nullable|exists:users,id',
            'prioritas' => 'nullable|in:Tinggi,Sedang,Rendah',
            'catatan' => 'nullable|string|max:1000',
        ], [
            'keputusan.required' => 'Keputusan verifikasi (terima atau tolak) wajib dipilih.',
            'keputusan.in' => 'Keputusan harus berupa diterima atau ditolak.',
            'alasan_penolakan.required_if' => 'Alasan penolakan wajib diisi bila laporan ditolak.',
            'officer_id.required_if' => 'Petugas lapangan wajib dipilih jika laporan diterima.',
            'officer_id.exists' => 'Petugas yang dipilih tidak ditemukan.',
        ]);

        $adminUser = Auth::user() ?? User::where('role', 'admin')->first();
        $adminId = $adminUser ? $adminUser->id : 1;

        if ($validated['keputusan'] === 'diterima') {
            // Validasi UC-11 Alur Alternatif A2: Terima tanpa memilih petugas atau petugas nonaktif ditolak
            $officer = User::find($validated['officer_id']);

            if (!$officer || $officer->role !== 'petugas') {
                throw ValidationException::withMessages([
                    'officer_id' => ['Pengguna yang dipilih bukan petugas lapangan yang sah.'],
                ]);
            }

            if (!$officer->is_active) {
                throw ValidationException::withMessages([
                    'officer_id' => ['Petugas yang dipilih sedang nonaktif. Silakan pilih petugas yang aktif.'],
                ]);
            }

            // Update status dan simpan penugasan
            $report->status_laporan = 'Ditugaskan';
            $report->admin_verifikator_id = $adminId;
            $report->petugas_id = $officer->id;
            $report->tanggal_ditugaskan = now();

            if (!empty($validated['prioritas'])) {
                $report->prioritas = $validated['prioritas'];
            } elseif (empty($report->prioritas)) {
                $report->prioritas = 'Sedang'; // Default prioritas
            }

            if (!empty($validated['catatan'])) {
                $report->catatan_verifikasi = $validated['catatan'];
            }

            $report->save();

            // PBI-17: Catat ke Audit Log
            AuditLog::createAuditLog(
                $adminId,
                'Verifikasi Laporan Diterima',
                'laporan_masalah_air',
                $report->kode_laporan,
                "Laporan {$report->kode_laporan} diterima dan ditugaskan kepada petugas {$officer->name} dengan prioritas {$report->prioritas}."
            );

            $message = "Laporan {$report->kode_laporan} berhasil diverifikasi dan ditugaskan kepada petugas {$officer->name}.";

        } else {
            // Keputusan: Ditolak (UC-11 Alur Alternatif A1: Wajib mengisi alasan penolakan)
            if (empty(trim($validated['alasan_penolakan'] ?? ''))) {
                throw ValidationException::withMessages([
                    'alasan_penolakan' => ['Alasan penolakan wajib diisi.'],
                ]);
            }

            $report->status_laporan = 'Ditolak';
            $report->admin_verifikator_id = $adminId;
            $report->petugas_id = null;
            $report->catatan_verifikasi = $validated['alasan_penolakan'];
            $report->save();

            // PBI-17: Catat ke Audit Log
            AuditLog::createAuditLog(
                $adminId,
                'Verifikasi Laporan Ditolak',
                'laporan_masalah_air',
                $report->kode_laporan,
                "Laporan {$report->kode_laporan} ditolak. Alasan: {$validated['alasan_penolakan']}"
            );

            $message = "Laporan {$report->kode_laporan} telah ditolak. Alasan penolakan telah tercatat.";
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => $report->fresh(['pelapor', 'titikAir', 'petugas', 'adminVerifikator']),
            ]);
        }

        return redirect()->back()->with('success', $message);
    }

    /**
     * PBI-16: Daftar laporan dengan penyaringan dan pencarian (GET /reports)
     */
    public function listReports(Request $request)
    {
        $filters = $this->extractFilters($request, 'all');
        $status = $filters['status'];
        $paginated = $this->buildFilteredQuery($filters)
            ->orderBy('tanggal_laporan', 'desc')
            ->paginate(15)
            ->withQueryString();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => collect($paginated->items())->map(function (LaporanMasalahAir $item) {
                    return [
                        'id' => $item->laporan_id,
                        'kode_laporan' => $item->kode_laporan,
                        'kategori' => $item->kategori_masalah,
                        'status' => $item->status_laporan,
                        'prioritas' => $item->prioritas,
                        'wilayah' => $item->wilayah,
                        'created_at' => optional($item->created_at)->toIso8601String(),
                    ];
                })->values(),
                'meta' => [
                    'current_page' => $paginated->currentPage(),
                    'last_page' => $paginated->lastPage(),
                    'total' => $paginated->total(),
                ],
            ]);
        }

        $reports = $paginated;

        $petugasAktif = User::where('role', 'petugas')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $semuaPetugas = User::where('role', 'petugas')
            ->orderBy('name')
            ->get();

        $counts = $this->getStatusCounts();

        return view('reports.verification', compact('reports', 'petugasAktif', 'semuaPetugas', 'counts', 'status'));
    }

    /**
     * Ekstrak dan validasi parameter filter laporan secara aman.
     */
    private function extractFilters(Request $request, string $defaultStatus): array
    {
        $allowedStatuses = ['all', 'Menunggu', 'Ditugaskan', 'Diproses', 'Selesai', 'Ditolak'];
        $status = (string) $request->query('status', $defaultStatus);
        if (! in_array($status, $allowedStatuses, true)) {
            $status = $defaultStatus;
        }

        $allowedPriorities = ['all', 'Tinggi', 'Sedang', 'Rendah'];
        $rawPriority = (string) $request->query('prioritas', 'all');
        $normalizedPriority = $rawPriority === 'all' ? 'all' : ucfirst(strtolower($rawPriority));
        if (! in_array($normalizedPriority, $allowedPriorities, true)) {
            $normalizedPriority = 'all';
        }

        return [
            'status' => $status,
            'kategori' => (string) $request->query('kategori', 'all'),
            'prioritas' => $normalizedPriority,
            'from' => $request->query('from'),
            'to' => $request->query('to'),
            'q' => trim((string) $request->query('q', '')),
        ];
    }

    /**
     * Bangun query laporan terfilter dengan eager loading untuk mencegah N+1.
     */
    private function buildFilteredQuery(array $filters)
    {
        $query = LaporanMasalahAir::with(['pelapor', 'titikAir', 'petugas', 'adminVerifikator']);

        if ($filters['status'] !== 'all') {
            $query->where('status_laporan', $filters['status']);
        }

        if ($filters['kategori'] !== '' && $filters['kategori'] !== 'all') {
            $query->where('kategori_masalah', $filters['kategori']);
        }

        if ($filters['prioritas'] !== 'all') {
            $query->where('prioritas', $filters['prioritas']);
        }

        if (! empty($filters['from'])) {
            $query->whereDate('tanggal_laporan', '>=', $filters['from']);
        }

        if (! empty($filters['to'])) {
            $query->whereDate('tanggal_laporan', '<=', $filters['to']);
        }

        if ($filters['q'] !== '') {
            $search = $filters['q'];
            $query->where(function ($q) use ($search) {
                $q->where('kode_laporan', 'like', "%{$search}%")
                  ->orWhere('kategori_masalah', 'like', "%{$search}%")
                  ->orWhere('wilayah', 'like', "%{$search}%")
                  ->orWhere('lokasi', 'like', "%{$search}%")
                  ->orWhere('deskripsi', 'like', "%{$search}%")
                  ->orWhereHas('pelapor', function ($sub) use ($search) {
                      $sub->where('name', 'like', "%{$search}%");
                  });
            });
        }

        return $query;
    }

    /**
     * Hitung ringkasan jumlah laporan per status dalam satu query agregasi.
     */
    private function getStatusCounts(): array
    {
        $grouped = LaporanMasalahAir::selectRaw('status_laporan, COUNT(*) as total')
            ->groupBy('status_laporan')
            ->pluck('total', 'status_laporan');

        return [
            'Menunggu' => (int) ($grouped['Menunggu'] ?? 0),
            'Ditugaskan' => (int) ($grouped['Ditugaskan'] ?? 0),
            'Diproses' => (int) ($grouped['Diproses'] ?? 0),
            'Selesai' => (int) ($grouped['Selesai'] ?? 0),
            'Ditolak' => (int) ($grouped['Ditolak'] ?? 0),
            'all' => (int) $grouped->sum(),
        ];
    }

    /**
     * PBI-16: Menentukan prioritas laporan (PATCH /reports/:id/priority)
     */
    public function updatePriority(Request $request, $id)
    {
        $validated = $request->validate([
            'prioritas' => 'required|in:tinggi,sedang,rendah,Tinggi,Sedang,Rendah',
        ], [
            'prioritas.required' => 'Prioritas wajib dipilih.',
            'prioritas.in' => 'Prioritas harus bernilai Tinggi, Sedang, atau Rendah.',
        ]);

        $report = LaporanMasalahAir::where('laporan_id', $id)
            ->orWhere('kode_laporan', $id)
            ->firstOrFail();

        if (! in_array($report->status_laporan, ['Ditugaskan', 'Diproses'], true)) {
            throw ValidationException::withMessages([
                'prioritas' => ['Prioritas hanya dapat diberikan pada laporan yang sudah diterima dan belum selesai.'],
            ]);
        }

        $normalizedPriority = ucfirst(strtolower($validated['prioritas']));
        $oldPriority = $report->prioritas ?? 'Belum diatur';

        $report->prioritas = $normalizedPriority;
        $report->save();

        $adminId = Auth::id() ?? User::where('role', 'admin')->value('id');
        AuditLog::createAuditLog(
            $adminId,
            'Ubah Prioritas Laporan',
            'laporan_masalah_air',
            $report->kode_laporan,
            "Prioritas laporan {$report->kode_laporan} diubah dari {$oldPriority} menjadi {$normalizedPriority}."
        );

        $message = "Prioritas laporan {$report->kode_laporan} berhasil diperbarui menjadi {$normalizedPriority}.";

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => $report->fresh(['pelapor', 'titikAir', 'petugas', 'adminVerifikator']),
            ]);
        }

        return redirect()->back()->with('success', $message);
    }
}
