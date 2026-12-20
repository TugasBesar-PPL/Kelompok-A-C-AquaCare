<?php

namespace App\Http\Controllers;

use App\Models\LaporanMasalahAir;
use App\Models\User;
use App\Services\VerificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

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

    public function photo($id)
    {
        $report = LaporanMasalahAir::where('laporan_id', $id)
            ->orWhere('kode_laporan', $id)
            ->firstOrFail();

        $path = $report->foto_laporan;
        if (! $path) {
            abort(404);
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return redirect()->away($path);
        }

        if (Storage::disk('local')->exists($path)) {
            return response()->file(Storage::disk('local')->path($path));
        }

        if (Storage::disk('public')->exists($path)) {
            return response()->file(Storage::disk('public')->path($path));
        }

        abort(404);
    }
}
