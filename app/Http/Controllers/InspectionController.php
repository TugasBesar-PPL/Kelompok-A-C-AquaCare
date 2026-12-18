<?php

namespace App\Http\Controllers;

use App\Models\JadwalPemeriksaan;
use App\Models\User;
use App\Services\InspectionService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class InspectionController extends Controller
{
    public function __construct(private readonly InspectionService $inspectionService) {}

    public function index(Request $request)
    {
        $user = Auth::user() ?? User::where('role', 'admin')->first();
        $isPetugasOnly = $user && $user->role === 'petugas';

        $inspections = $this->inspectionService->getFilteredInspections($request, $user, $isPetugasOnly);
        $counts = $this->inspectionService->getStatusCounts($user, $isPetugasOnly);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => $inspections->map(fn ($item) => [
                    'id' => $item->jadwal_id,
                    'water_point_id' => $item->titik_air_id,
                    'officer_id' => $item->petugas_id,
                    'tanggal_jadwal' => $item->tanggal_jadwal->toIso8601String(),
                    'durasi_menit' => $item->durasi_menit,
                    'status' => $item->status_pemeriksaan,
                    'catatan' => $item->catatan,
                    'titik_air' => $item->titikAir,
                    'petugas' => $item->petugas,
                ]),
                'counts' => $counts,
            ]);
        }

        $support = $this->inspectionService->getSupportData();

        return view('inspections.index', [
            'inspections' => $inspections,
            'titikAirList' => $support['titikAirList'],
            'petugasAktif' => $support['petugasAktif'],
            'semuaPetugas' => $support['semuaPetugas'],
            'counts' => $counts,
            'user' => $user,
            'isPetugasOnly' => $isPetugasOnly,
        ]);
    }

    public function store(Request $request)
    {
        if (Auth::check() && Auth::user()->role === 'petugas') {
            abort(403, 'Petugas lapangan tidak memiliki izin membuat jadwal pemeriksaan.');
        }

        $validated = $request->validate([
            'water_point_id' => 'required|exists:titik_sumber_air,titik_air_id',
            'officer_id' => 'required|exists:users,id',
            'tanggal_jadwal' => 'required|date',
            'durasi_menit' => 'required|integer|min:15|max:480',
            'catatan' => 'nullable|string|max:1000',
        ], [
            'water_point_id.required' => 'Titik sumber air wajib dipilih.',
            'officer_id.required' => 'Petugas lapangan wajib dipilih.',
            'tanggal_jadwal.required' => 'Tanggal dan jam mulai jadwal wajib diisi.',
            'durasi_menit.required' => 'Durasi pemeriksaan wajib diisi (minimal 15 menit).',
        ]);

        $tanggalMulai = Carbon::parse($validated['tanggal_jadwal']);
        $officer = $this->inspectionService->validateScheduleAndOfficer(
            $tanggalMulai,
            $validated['officer_id'],
            'Jadwal pemeriksaan tidak boleh berada di waktu lampau.'
        );

        $bentrok = $this->inspectionService->detectCollision(
            $validated['officer_id'],
            $validated['water_point_id'],
            $tanggalMulai,
            (int) $validated['durasi_menit']
        );

        if ($bentrok) {
            return $this->collisionResponse($request, $bentrok);
        }

        $jadwal = $this->inspectionService->createInspection($validated, $officer, Auth::user());
        $successMsg = "Jadwal pemeriksaan untuk {$officer->name} di {$jadwal->titikAir->nama} berhasil dibuat tanpa bentrok.";

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $successMsg,
                'data' => $jadwal->fresh(['titikAir', 'petugas']),
            ], 201);
        }

        return redirect()->route('inspections.index')->with('success', $successMsg);
    }

    public function update(Request $request, $id)
    {
        if (Auth::check() && Auth::user()->role === 'petugas') {
            abort(403, 'Petugas lapangan tidak memiliki izin mengubah jadwal pemeriksaan.');
        }

        $jadwal = JadwalPemeriksaan::findOrFail($id);

        $validated = $request->validate([
            'officer_id' => 'required|exists:users,id',
            'tanggal_jadwal' => 'required|date',
            'durasi_menit' => 'required|integer|min:15|max:480',
            'catatan' => 'nullable|string|max:1000',
        ]);

        $tanggalMulai = Carbon::parse($validated['tanggal_jadwal']);
        $this->inspectionService->validateScheduleAndOfficer(
            $tanggalMulai,
            $validated['officer_id'],
            'Jadwal pemeriksaan tidak boleh dipindahkan ke waktu lampau.'
        );

        $bentrok = $this->inspectionService->detectCollision(
            $validated['officer_id'],
            $jadwal->titik_air_id,
            $tanggalMulai,
            (int) $validated['durasi_menit'],
            $jadwal->jadwal_id
        );

        if ($bentrok) {
            return $this->collisionResponse($request, $bentrok);
        }

        $this->inspectionService->updateInspection($jadwal, $validated, Auth::user());
        $msg = 'Jadwal pemeriksaan berhasil diperbarui.';

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'data' => $jadwal->fresh(['titikAir', 'petugas']),
            ]);
        }

        return redirect()->route('inspections.index')->with('success', $msg);
    }

    public function updateStatus(Request $request, $id)
    {
        $jadwal = JadwalPemeriksaan::findOrFail($id);
        $validated = $request->validate([
            'status' => 'required|in:dijadwalkan,selesai,dibatalkan',
        ]);

        $user = Auth::user() ?? User::where('role', 'admin')->first();

        if ($user && $user->role === 'petugas' && $jadwal->petugas_id !== $user->id) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki wewenang untuk mengubah status jadwal milik petugas lain.',
                ], 403);
            }

            return redirect()->back()->withErrors(['status' => 'Anda hanya dapat mengubah jadwal milik Anda sendiri.']);
        }

        $this->inspectionService->updateStatus($jadwal, $validated['status'], $user);
        $msg = "Status jadwal pemeriksaan berhasil diubah menjadi '" . ucfirst($validated['status']) . "'.";

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'data' => $jadwal->fresh(['titikAir', 'petugas']),
            ]);
        }

        return redirect()->back()->with('success', $msg);
    }

    private function collisionResponse(Request $request, array $bentrok)
    {
        if ($request->wantsJson()) {
            return response()->json([
                'success' => false,
                'message' => $bentrok['alasan'],
                'conflict' => $bentrok['conflict_schedule'],
            ], 409);
        }

        return redirect()->back()->withInput()->withErrors(['bentrok' => $bentrok['alasan']]);
    }
}
