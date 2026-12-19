<?php

namespace App\Http\Controllers;

use App\Models\LaporanMasalahAir;
use App\Models\User;
use App\Services\PrioritySlaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PrioritySlaController extends Controller
{
    public function __construct(private readonly PrioritySlaService $prioritySlaService) {}

    public function index(Request $request)
    {
        $filters = [
            'status_sla' => $request->query('status_sla', 'all'),
            'prioritas' => $request->query('prioritas', 'all'),
            'kategori' => $request->query('kategori', 'all'),
            'wilayah' => $request->query('wilayah', 'all'),
            'q' => trim((string) $request->query('q', '')),
        ];

        $reports = $this->prioritySlaService->getFilteredReports($filters);
        $summary = $this->prioritySlaService->getSummaryCounts();
        $rules = $this->prioritySlaService->getRules();
        $duplicateGroups = $this->prioritySlaService->detectDuplicateGroups();
        $wilayahList = LaporanMasalahAir::select('wilayah')->distinct()->orderBy('wilayah')->pluck('wilayah');
        $activeTab = $request->query('tab', 'sla');

        return view('admin.priority-sla', compact(
            'reports',
            'summary',
            'rules',
            'duplicateGroups',
            'wilayahList',
            'filters',
            'activeTab'
        ));
    }

    public function updateRule(Request $request, string $prioritas)
    {
        $validated = $request->validate([
            'durasi_jam' => 'required|integer|min:1|max:720',
            'persentase_peringatan' => 'required|integer|min:10|max:99',
        ]);

        $adminId = Auth::id() ?? User::where('role', 'admin')->value('id');
        $this->prioritySlaService->updateRule(
            $prioritas,
            (int) $validated['durasi_jam'],
            (int) $validated['persentase_peringatan'],
            $adminId
        );

        return redirect()->route('reports.priority-sla')->with('success', 'Aturan SLA berhasil diperbarui.');
    }

    public function updatePriority(Request $request, $id)
    {
        $validated = $request->validate([
            'prioritas' => 'required|in:Tinggi,Sedang,Rendah,tinggi,sedang,rendah',
            'alasan' => 'required|string|min:5|max:500',
        ], [
            'alasan.required' => 'Alasan perubahan prioritas wajib diisi.',
            'alasan.min' => 'Alasan perubahan prioritas minimal 5 karakter.',
        ]);

        $report = LaporanMasalahAir::where('laporan_id', $id)->orWhere('kode_laporan', $id)->firstOrFail();
        $adminId = Auth::id() ?? User::where('role', 'admin')->value('id');

        $this->prioritySlaService->updatePriorityWithReason($report, $validated['prioritas'], $validated['alasan'], $adminId);

        return redirect()->route('reports.priority-sla')->with('success', "Prioritas laporan {$report->kode_laporan} berhasil diperbarui.");
    }

    public function escalate()
    {
        $adminId = Auth::id() ?? User::where('role', 'admin')->value('id');
        $count = $this->prioritySlaService->runAutoEscalation($adminId);

        $message = $count > 0
            ? "Evaluasi selesai: {$count} laporan terlambat berhasil dieskalasi otomatis."
            : 'Evaluasi selesai: tidak ada laporan terlambat yang perlu dieskalasi.';

        return redirect()->route('reports.priority-sla')->with('success', $message);
    }

    public function merge(Request $request)
    {
        $validated = $request->validate([
            'parent_laporan_id' => 'required|integer|exists:laporan_masalah_air,laporan_id',
            'duplicate_ids' => 'required|array|min:1',
            'duplicate_ids.*' => 'integer|exists:laporan_masalah_air,laporan_id|different:parent_laporan_id',
        ], [
            'duplicate_ids.*.different' => 'Laporan tidak dapat digabungkan dengan dirinya sendiri.',
        ]);

        $adminId = Auth::id() ?? User::where('role', 'admin')->value('id');
        $mergedCount = $this->prioritySlaService->mergeDuplicates(
            (int) $validated['parent_laporan_id'],
            $validated['duplicate_ids'],
            $adminId
        );

        return redirect()->route('reports.priority-sla', ['tab' => 'duplicates'])
            ->with('success', "{$mergedCount} laporan duplikat berhasil digabungkan ke laporan induk.");
    }
}
