<?php

namespace App\Http\Controllers\Api\Modul1;

use App\Http\Controllers\Controller;
use App\Models\Cabang;
use App\Traits\ApiResponse;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CabangApiController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $query = Cabang::query()->orderBy('id');

        if ($request->filled('aktif')) {
            $query->where('aktif', $request->boolean('aktif'));
        }

        return $this->ok($query->get(), 'Daftar cabang berhasil diambil.');
    }

    public function store(Request $request): JsonResponse
    {
        if ($request->user()->role !== 'owner') {
            return $this->fail('Akses khusus owner.', 403);
        }

        $validated = $request->validate([
            'kode_cabang' => ['required', 'string', 'max:20', 'unique:cabang,kode_cabang'],
            'nama_cabang' => ['required', 'string', 'max:100'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        $validated['aktif'] = $request->has('aktif') ? $request->boolean('aktif') : true;

        $cabang = Cabang::create($validated);

        return $this->ok($cabang, 'Cabang berhasil ditambahkan.', 201);
    }

    public function show(Cabang $cabang): JsonResponse
    {
        return $this->ok($cabang, 'Detail cabang berhasil diambil.');
    }

    public function update(Request $request, Cabang $cabang): JsonResponse
    {
        if ($request->user()->role !== 'owner') {
            return $this->fail('Akses khusus owner.', 403);
        }

        $validated = $request->validate([
            'kode_cabang' => ['sometimes', 'required', 'string', 'max:20', Rule::unique('cabang', 'kode_cabang')->ignore($cabang->id)],
            'nama_cabang' => ['sometimes', 'required', 'string', 'max:100'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'aktif' => ['sometimes', 'boolean'],
        ]);

        if ($request->has('aktif')) {
            $validated['aktif'] = $request->boolean('aktif');
        }

        $cabang->update($validated);

        return $this->ok($cabang->fresh(), 'Cabang berhasil diperbarui.');
    }

    public function destroy(Request $request, Cabang $cabang): JsonResponse
    {
        if ($request->user()->role !== 'owner') {
            return $this->fail('Akses khusus owner.', 403);
        }

        try {
            $cabang->delete();
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? null) === '23000') {
                return $this->fail('Cabang tidak dapat dihapus karena masih memiliki data terkait.', 409);
            }
            throw $e;
        }

        return $this->ok(null, 'Cabang berhasil dihapus.');
    }
}