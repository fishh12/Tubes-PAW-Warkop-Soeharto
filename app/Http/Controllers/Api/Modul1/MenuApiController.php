<?php

namespace App\Http\Controllers\Api\Modul1;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Traits\ApiResponse;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MenuApiController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $query = Menu::with('kategori')->orderBy('kategori_id')->orderBy('nama_menu');

        if ($request->filled('kategori_id')) {
            $query->where('kategori_id', $request->integer('kategori_id'));
        }

        if ($request->filled('search')) {
            $search = $request->string('search');
            $query->where('nama_menu', 'like', "%{$search}%");
        }

        if ($request->filled('tersedia')) {
            $query->where('tersedia', $request->boolean('tersedia'));
        }

        if ($request->filled('aktif')) {
            $query->where('aktif', $request->boolean('aktif'));
        }

        $items = $query->get()->map(fn (Menu $menu) => $this->formatMenu($menu));

        return $this->ok($items, 'Daftar menu berhasil diambil.');
    }

    public function store(Request $request): JsonResponse
    {
        if ($request->user()->role !== 'owner') {
            return $this->fail('Akses khusus owner.', 403);
        }

        $validated = $request->validate([
            'kategori_id' => ['required', 'exists:kategori_menu,id'],
            'nama_menu' => ['required', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string'],
            'harga' => ['required', 'numeric', 'min:0'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'tersedia' => ['nullable', 'boolean'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        if ($request->hasFile('foto')) {
            $validated['foto_path'] = $request->file('foto')->store('menu', 'public');
        }
        unset($validated['foto']);

        $validated['tersedia'] = $request->has('tersedia') ? $request->boolean('tersedia') : true;
        $validated['aktif'] = $request->has('aktif') ? $request->boolean('aktif') : true;

        $menu = Menu::create($validated)->load('kategori');

        return $this->ok($this->formatMenu($menu), 'Menu berhasil ditambahkan.', 201);
    }

    public function show(Menu $menu): JsonResponse
    {
        return $this->ok($this->formatMenu($menu->load('kategori')), 'Detail menu berhasil diambil.');
    }

    public function update(Request $request, Menu $menu): JsonResponse
    {
        if ($request->user()->role !== 'owner') {
            return $this->fail('Akses khusus owner.', 403);
        }

        $validated = $request->validate([
            'kategori_id' => ['sometimes', 'required', 'exists:kategori_menu,id'],
            'nama_menu' => ['sometimes', 'required', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string'],
            'harga' => ['sometimes', 'required', 'numeric', 'min:0'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'tersedia' => ['sometimes', 'boolean'],
            'aktif' => ['sometimes', 'boolean'],
        ]);

        if ($request->hasFile('foto')) {
            if ($menu->foto_path) {
                Storage::disk('public')->delete($menu->foto_path);
            }
            $validated['foto_path'] = $request->file('foto')->store('menu', 'public');
        }
        unset($validated['foto']);

        if ($request->has('tersedia')) {
            $validated['tersedia'] = $request->boolean('tersedia');
        }

        if ($request->has('aktif')) {
            $validated['aktif'] = $request->boolean('aktif');
        }

        $menu->update($validated);

        return $this->ok($this->formatMenu($menu->fresh()->load('kategori')), 'Menu berhasil diperbarui.');
    }

    public function toggleTersedia(Request $request, Menu $menu): JsonResponse
    {
        if ($request->user()->role !== 'owner') {
            return $this->fail('Akses khusus owner.', 403);
        }

        $menu->update(['tersedia' => ! $menu->tersedia]);

        return $this->ok($this->formatMenu($menu->fresh()->load('kategori')), 'Status ketersediaan menu berhasil diubah.');
    }

    public function destroy(Request $request, Menu $menu): JsonResponse
    {
        if ($request->user()->role !== 'owner') {
            return $this->fail('Akses khusus owner.', 403);
        }

        try {
            $fotoPath = $menu->foto_path;
            $menu->delete();

            if ($fotoPath) {
                Storage::disk('public')->delete($fotoPath);
            }
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? null) === '23000') {
                return $this->fail('Menu tidak dapat dihapus karena masih tercatat pada detail pesanan.', 409);
            }
            throw $e;
        }

        return $this->ok(null, 'Menu berhasil dihapus.');
    }

    private function formatMenu(Menu $menu): array
    {
        return array_merge($menu->toArray(), [
            'foto_url' => $menu->foto_path ? asset('storage/' . $menu->foto_path) : null,
        ]);
    }
}