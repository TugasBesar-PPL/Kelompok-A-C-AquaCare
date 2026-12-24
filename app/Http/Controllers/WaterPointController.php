<?php

namespace App\Http\Controllers;

use App\Models\TitikSumberAir;
use App\Http\Requests\StoreWaterPointRequest;
use App\Http\Requests\UpdateWaterPointRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class WaterPointController extends Controller
{
    /**
     * PBI-01: Menampilkan daftar titik sumber air
     */
    public function index(Request $request)
    {
        $filters = $request->only(['wilayah', 'jenis', 'status', 'q']);
        $perPage = max(1, min((int) $request->query('per_page', 10), 50));

        $waterPoints = TitikSumberAir::filter($filters)
            ->latest('updated_at')
            ->paginate($perPage)
            ->withQueryString();

        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'data' => $waterPoints->items(),
                'meta' => [
                    'current_page' => $waterPoints->currentPage(),
                    'last_page' => $waterPoints->lastPage(),
                    'total' => $waterPoints->total(),
                ],
            ]);
        }

        $daftarWilayah = TitikSumberAir::distinct()->orderBy('wilayah')->pluck('wilayah');
        $daftarJenis = TitikSumberAir::distinct()->orderBy('jenis')->pluck('jenis');

        return view('water-points.index', compact(
            'waterPoints',
            'daftarWilayah',
            'daftarJenis',
            'filters'
        ));
    }

    /**
     * Halaman form tambah titik air
     */
    public function create()
    {
        return view('water-points.create');
    }

    /**
     * PBI-01: Simpan titik sumber air baru
     */
    public function store(StoreWaterPointRequest $request)
    {
        $validated = $request->validated();

        $validated['kode_titik'] = $this->generateKodeTitik();
        $validated['status_terkini'] = 'Belum Diuji';

        // Handle upload foto.
        if ($request->hasFile('foto')) {
            $validated['foto'] = $request->file('foto')
                ->store('water-points', 'public');
        }

        $point = TitikSumberAir::create($validated);

        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'message' => 'Titik sumber air berhasil ditambahkan.',
                'data' => $point,
            ], 201);
        }

        return redirect()
            ->route('water-points.index')
            ->with('success', 'Titik sumber air berhasil ditambahkan.');
    }

    /**
     * PBI-01: Detail satu titik sumber air
     */
    public function show(Request $request, $id)
    {
        $point = TitikSumberAir::findOrFail($id);

        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'data' => $point,
            ]);
        }

        return view('water-points.show', compact('point'));
    }

    /**
     * Halaman form edit titik air
     */
    public function edit($id)
    {
        $point = TitikSumberAir::findOrFail($id);

        return view('water-points.edit', compact('point'));
    }

    /**
     * PBI-01: Perbarui data titik sumber air
     */
    public function update(UpdateWaterPointRequest $request, $id)
    {
        $point = TitikSumberAir::findOrFail($id);
        $validated = $request->validated();

        if ($request->hasFile('foto')) {
            if ($point->foto && Storage::disk('public')->exists($point->foto)) {
                Storage::disk('public')->delete($point->foto);
            }

            $validated['foto'] = $request->file('foto')
                ->store('water-points', 'public');
        }

        $point->update($validated);

        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'message' => 'Data titik sumber air berhasil diperbarui.',
                'data' => $point,
            ]);
        }

        return redirect()
            ->route('water-points.index')
            ->with('success', 'Data titik sumber air berhasil diperbarui.');
    }

    /**
     * PBI-01: Hapus data titik sumber air
     */
    public function destroy(Request $request, $id)
    {
        $point = TitikSumberAir::findOrFail($id);

        if ($point->hasPengukuran()) {
            $errorMessage = 'Titik air tidak dapat dihapus karena sudah memiliki riwayat pengukuran kualitas air.';

            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => $errorMessage,
                ], 422);
            }

            return redirect()->back()->with('error', $errorMessage);
        }

        if ($point->foto && Storage::disk('public')->exists($point->foto)) {
            Storage::disk('public')->delete($point->foto);
        }

        $point->delete();

        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'message' => 'Titik sumber air berhasil dihapus.',
            ]);
        }

        return redirect()
            ->route('water-points.index')
            ->with('success', 'Titik sumber air berhasil dihapus.');
    }

    /**
     * PBI-10: Peta Sebaran Titik Sumber Air (Web & API)
     */
    public function map(Request $request)
    {
        $filters = $request->only(['status', 'wilayah', 'q']);

        $points = TitikSumberAir::filter($filters)
            ->orderBy('nama')
            ->get([
                'titik_air_id',
                'kode_titik',
                'nama',
                'jenis',
                'alamat',
                'wilayah',
                'latitude',
                'longitude',
                'status_terkini',
                'pengukuran_terakhir',
            ]);

        if ($request->wantsJson() || $request->is('api/*') || $request->is('map/water-points')) {
            return response()->json([
                'success' => true,
                'data' => $points,
            ]);
        }

        $daftarWilayah = TitikSumberAir::distinct()->orderBy('wilayah')->pluck('wilayah');

        return view('water-points.map', compact('points', 'daftarWilayah', 'filters'));
    }

    /**
     * Generate kode titik unik otomatis dengan format ST-01, ST-02, dst.
     */
    private function generateKodeTitik(): string
    {
        $lastNumber = TitikSumberAir::query()
            ->where('kode_titik', 'like', 'ST-%')
            ->pluck('kode_titik')
            ->map(fn ($code) => (int) substr($code, 3))
            ->max() ?? 0;

        $nextNumber = $lastNumber + 1;
        $kodeTitik = sprintf('ST-%02d', $nextNumber);

        while (TitikSumberAir::where('kode_titik', $kodeTitik)->exists()) {
            $nextNumber++;
            $kodeTitik = sprintf('ST-%02d', $nextNumber);
        }

        return $kodeTitik;
    }
}
