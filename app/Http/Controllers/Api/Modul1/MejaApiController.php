<?php

namespace App\Http\Controllers\Api\Modul1;

use App\Http\Controllers\Controller;
use App\Models\Cabang;
use App\Models\Meja;
use App\Traits\ApiResponse;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class MejaApiController extends Controller
{
    use ApiResponse;

    private const ALLOWED_AREAS = ['indoor', 'outdoor'];

    public function index(Request $request): JsonResponse
    {
        $query = Meja::with('cabang')->orderBy('cabang_id')->orderBy('nomor_meja');

        if ($request->filled('cabang_id')) {
            $query->where('cabang_id', $request->integer('cabang_id'));
        }

        if ($request->filled('area') && is_string($request->input('area'))) {
            $query->where('area', strtolower(trim($request->input('area'))));
        }

        if ($request->filled('aktif')) {
            $query->where('aktif', $request->boolean('aktif'));
        }

        return $this->ok($query->get(), 'Daftar meja berhasil diambil.');
    }

    public function store(Request $request): JsonResponse
    {
        if ($request->user()->role !== 'owner') {
            return $this->fail('Akses khusus owner.', 403);
        }

        $this->normalizeArea($request);

        $validated = $request->validate([
            'cabang_id' => ['required', 'exists:cabang,id'],
            'nomor_meja' => [
                'required',
                'string',
                'max:20',
                Rule::unique('meja', 'nomor_meja')->where(fn ($q) => $q->where('cabang_id', $request->input('cabang_id'))),
            ],
            'area' => ['nullable', 'string', Rule::in(self::ALLOWED_AREAS)],
            'kode_qr' => ['nullable', 'string', 'max:100', 'unique:meja,kode_qr'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        if (empty($validated['kode_qr'])) {
            $cabang = Cabang::findOrFail($validated['cabang_id']);
            $kodeCabang = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $cabang->kode_cabang));
            $nomorClean = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $validated['nomor_meja']));
            $generatedQr = "QR-{$kodeCabang}-{$nomorClean}";

            if (Meja::where('kode_qr', $generatedQr)->exists()) {
                return $this->fail("Kode QR otomatis '{$generatedQr}' sudah digunakan, kirim nilai kode_qr unik.", 422);
            }

            $validated['kode_qr'] = $generatedQr;
        }

        $validated['aktif'] = $request->has('aktif') ? $request->boolean('aktif') : true;

        $meja = Meja::create($validated)->load('cabang');

        return $this->ok($meja, 'Meja berhasil ditambahkan.', 201);
    }

    public function show(Meja $meja): JsonResponse
    {
        return $this->ok($meja->load('cabang'), 'Detail meja berhasil diambil.');
    }

    public function update(Request $request, Meja $meja): JsonResponse
    {
        if ($request->user()->role !== 'owner') {
            return $this->fail('Akses khusus owner.', 403);
        }

        $this->normalizeArea($request);

        $targetCabangId = $request->input('cabang_id', $meja->cabang_id);

        $validated = $request->validate([
            'cabang_id' => ['sometimes', 'required', 'exists:cabang,id'],
            'nomor_meja' => [
                'sometimes',
                'required',
                'string',
                'max:20',
                Rule::unique('meja', 'nomor_meja')
                    ->where(fn ($q) => $q->where('cabang_id', $targetCabangId))
                    ->ignore($meja->id),
            ],
            'area' => ['sometimes', 'nullable', 'string', Rule::in(self::ALLOWED_AREAS)],
            'kode_qr' => ['sometimes', 'required', 'string', 'max:100', Rule::unique('meja', 'kode_qr')->ignore($meja->id)],
            'aktif' => ['sometimes', 'boolean'],
        ]);

        if ($request->has('aktif')) {
            $validated['aktif'] = $request->boolean('aktif');
        }

        $meja->update($validated);

        return $this->ok($meja->fresh()->load('cabang'), 'Meja berhasil diperbarui.');
    }

    public function qr(Meja $meja): JsonResponse
    {
        $orderUrl = url('/order/' . $meja->kode_qr);
        $svg = QrCode::format('svg')->size(250)->generate($orderUrl);

        return $this->ok([
            'meja_id' => $meja->id,
            'nomor_meja' => $meja->nomor_meja,
            'kode_qr' => $meja->kode_qr,
            'order_url' => $orderUrl,
            'qr_svg_data_uri' => 'data:image/svg+xml;base64,' . base64_encode($svg),
        ], 'Data QR meja berhasil dibuat.');
    }

    public function destroy(Request $request, Meja $meja): JsonResponse
    {
        if ($request->user()->role !== 'owner') {
            return $this->fail('Akses khusus owner.', 403);
        }

        try {
            $meja->delete();
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? null) === '23000') {
                return $this->fail('Meja tidak dapat dihapus karena masih memiliki riwayat pesanan.', 409);
            }
            throw $e;
        }

        return $this->ok(null, 'Meja berhasil dihapus.');
    }

    private function normalizeArea(Request $request): void
    {
        if ($request->has('area') && is_string($request->input('area'))) {
            $normalized = strtolower(trim($request->input('area')));
            $request->merge(['area' => $normalized === '' ? null : $normalized]);
        }
    }
}