<?php

namespace App\Http\Controllers;

use App\Models\LaporanMasalahAir;
use App\Models\User;
use App\Services\VerificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class VerificationController extends Controller
{
    public function __construct(private readonly VerificationService $verificationService) {}

    public function index(Request $request)
    {
        $filters = $this->verificationService->extractFilters($request, 'Menunggu');
        $status = $filters['status'];
        $reports = $this->verificationService->getFilteredReports($filters);
        $counts = $this->verificationService->getStatusCounts();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => $reports->items(),
                'counts' => $counts,
            ]);
        }

        $officers = $this->verificationService->getOfficerSupportData();

        return view('reports.verification', [
            'reports' => $reports,
            'petugasAktif' => $officers['petugasAktif'],
            'semuaPetugas' => $officers['semuaPetugas'],
            'counts' => $counts,
            'status' => $status,
        ]);
    }

    public function show($id, Request $request)
    {
        $report = LaporanMasalahAir::with(['pelapor', 'titikAir', 'petugas', 'adminVerifikator', 'riwayatPenanganan'])
            ->where('laporan_id', $id)
            ->orWhere('kode_laporan', $id)
            ->firstOrFail();

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'data' => $report]);
        }

        return view('reports.show', [
            'report' => $report,
            'isResidentView' => false,
        ]);
    }

    public function update(Request $request, $id)
    {
        $report = LaporanMasalahAir::where('laporan_id', $id)
            ->orWhere('kode_laporan', $id)
            ->firstOrFail();

        $validated = $request->validate([
            'keputusan' => 'required|in:diterima,ditolak',
            'officer_id' => 'required_if:keputusan,diterima|nullable|exists:users,id',
            'prioritas' => 'nullable|in:Rendah,Sedang,Tinggi',
            'catatan_verifikasi' => 'nullable|string|max:1000',
            'catatan' => 'nullable|string|max:1000',
            'alasan_penolakan' => 'required_if:keputusan,ditolak|nullable|string|min:5|max:1000',
        ], [
            'keputusan.required' => 'Keputusan verifikasi (terima atau tolak) wajib dipilih.',
            'officer_id.required_if' => 'Petugas lapangan wajib dipilih jika laporan diterima.',
            'alasan_penolakan.required_if' => 'Alasan penolakan wajib diisi jika laporan ditolak.',
            'alasan_penolakan.min' => 'Alasan penolakan minimal 5 karakter.',
        ]);

        $adminId = Auth::id() ?? User::where('role', 'admin')->value('id');
        $message = $this->verificationService->verifyReport($report, $validated, $adminId);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => $report->fresh(['pelapor', 'titikAir', 'petugas', 'adminVerifikator']),
            ]);
        }

        return redirect()->back()->with('success', $message);
    }

    public function listReports(Request $request)
    {
        $filters = $this->verificationService->extractFilters($request, 'all');
        $status = $filters['status'];
        $paginated = $this->verificationService->getFilteredReports($filters);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => collect($paginated->items())->map(fn (LaporanMasalahAir $item) => [
                    'id' => $item->laporan_id,
                    'kode_laporan' => $item->kode_laporan,
                    'kategori' => $item->kategori_masalah,
                    'status' => $item->status_laporan,
                    'prioritas' => $item->prioritas,
                    'wilayah' => $item->wilayah,
                    'created_at' => optional($item->created_at)->toIso8601String(),
                ])->values(),
                'meta' => [
                    'current_page' => $paginated->currentPage(),
                    'last_page' => $paginated->lastPage(),
                    'total' => $paginated->total(),
                ],
            ]);
        }

        $officers = $this->verificationService->getOfficerSupportData();

        return view('reports.verification', [
            'reports' => $paginated,
            'petugasAktif' => $officers['petugasAktif'],
            'semuaPetugas' => $officers['semuaPetugas'],
            'counts' => $this->verificationService->getStatusCounts(),
            'status' => $status,
        ]);
    }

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

        $adminId = Auth::id() ?? User::where('role', 'admin')->value('id');
        $message = $this->verificationService->updatePriority($report, $validated['prioritas'], $adminId);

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
