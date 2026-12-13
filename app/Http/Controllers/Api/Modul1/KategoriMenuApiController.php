<?php

namespace App\Http\Controllers\Api\Modul1;

use App\Http\Controllers\Controller;
use App\Models\KategoriMenu;
use App\Traits\ApiResponse;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class KategoriMenuApiController extends Controller
{
    use ApiResponse;

    public function index(): JsonResponse
    {
        $items = KategoriMenu::orderBy('urutan')->orderBy('id')->get();

        return $this->ok($items, 'Daftar kategori menu berhasil diambil.');
    }

    public function store(Request $request): JsonResponse
    {
        if ($request->user()->role !== 'owner') {
            return $this->fail('Akses khusus owner.', 403);
        }

        $validated = $request->validate([
            'nama_kategori' => ['required', 'string', 'max:100'],
            'urutan' => ['nullable', 'integer', 'min:0'],
        ]);

        $validated['urutan'] = $validated['urutan'] ?? 0;

        $kategori = KategoriMenu::create($validated);

        return $this->ok($kategori, 'Kategori menu berhasil ditambahkan.', 201);
    }

    public function show(KategoriMenu $kategoriMenu): JsonResponse
    {
        return $this->ok($kategoriMenu, 'Detail kategori menu berhasil diambil.');
    }

    public function update(Request $request, KategoriMenu $kategoriMenu): JsonResponse
    {
        if ($request->user()->role !== 'owner') {
            return $this->fail('Akses khusus owner.', 403);
        }

        $validated = $request->validate([
            'nama_kategori' => ['sometimes', 'required', 'string', 'max:100'],
            'urutan' => ['sometimes', 'integer', 'min:0'],
        ]);

        $kategoriMenu->update($validated);

        return $this->ok($kategoriMenu->fresh(), 'Kategori menu berhasil diperbarui.');
    }

    public function destroy(Request $request, KategoriMenu $kategoriMenu): JsonResponse
    {
        if ($request->user()->role !== 'owner') {
            return $this->fail('Akses khusus owner.', 403);
        }

        try {
            $kategoriMenu->delete();
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? null) === '23000') {
                return $this->fail('Kategori tidak dapat dihapus karena masih digunakan oleh menu.', 409);
            }
            throw $e;
        }

        return $this->ok(null, 'Kategori menu berhasil dihapus.');
    }
}