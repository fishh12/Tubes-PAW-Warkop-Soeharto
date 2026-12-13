<?php

namespace App\Http\Controllers\Api\Modul2;

use App\Http\Controllers\Controller;
use App\Models\AkunPembayaran;
use App\Traits\ApiResponse;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class AkunPembayaranApiController extends Controller
{
    use ApiResponse;

    public function index(Request $request)
    {
        $cabangId = $request->user()->cabang_id;

        $akunList = AkunPembayaran::with('cabang')
            ->where('cabang_id', $cabangId)
            ->orderByDesc('aktif')
            ->orderByDesc('id')
            ->get()
            ->map(fn (AkunPembayaran $akun) => $this->formatAkun($akun));

        return $this->ok($akunList, 'Daftar akun pembayaran QRIS berhasil diambil.');
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nama_merchant' => ['required', 'string', 'max:100'],
            'gambar_qris' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        if ($validator->fails()) {
            return $this->fail('Validasi gagal.', 422, $validator->errors());
        }

        $validated = $validator->validated();
        $path = $request->file('gambar_qris')->store('qris', 'public');

        $akun = AkunPembayaran::create([
            'cabang_id' => $request->user()->cabang_id,
            'metode' => 'qris_statis',
            'nama_merchant' => $validated['nama_merchant'],
            'gambar_qris' => $path,
            'aktif' => $request->boolean('aktif'),
        ]);

        $akun->load('cabang');

        return $this->ok($this->formatAkun($akun), 'Akun pembayaran QRIS berhasil ditambahkan.', 201);
    }

    public function show(Request $request, AkunPembayaran $akunPembayaran)
    {
        if ((int) $akunPembayaran->cabang_id !== (int) $request->user()->cabang_id) {
            return $this->fail('Anda tidak memiliki akses ke akun pembayaran cabang lain.', 403);
        }

        $akunPembayaran->load('cabang');

        return $this->ok($this->formatAkun($akunPembayaran), 'Detail akun pembayaran QRIS berhasil diambil.');
    }

    public function update(Request $request, AkunPembayaran $akunPembayaran)
    {
        if ((int) $akunPembayaran->cabang_id !== (int) $request->user()->cabang_id) {
            return $this->fail('Anda tidak memiliki akses ke akun pembayaran cabang lain.', 403);
        }

        $validator = Validator::make($request->all(), [
            'nama_merchant' => ['sometimes', 'required', 'string', 'max:100'],
            'gambar_qris' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        if ($validator->fails()) {
            return $this->fail('Validasi gagal.', 422, $validator->errors());
        }

        $validated = $validator->validated();
        $path = $akunPembayaran->gambar_qris;

        if ($request->hasFile('gambar_qris')) {
            if ($path && Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
            $path = $request->file('gambar_qris')->store('qris', 'public');
        }

        $akunPembayaran->update([
            'nama_merchant' => $validated['nama_merchant'] ?? $akunPembayaran->nama_merchant,
            'gambar_qris' => $path,
            'aktif' => $request->has('aktif') ? $request->boolean('aktif') : $akunPembayaran->aktif,
        ]);

        $akunPembayaran->load('cabang');

        return $this->ok($this->formatAkun($akunPembayaran), 'Data akun QRIS berhasil diperbarui.');
    }

    public function destroy(Request $request, AkunPembayaran $akunPembayaran)
    {
        if ((int) $akunPembayaran->cabang_id !== (int) $request->user()->cabang_id) {
            return $this->fail('Anda tidak memiliki akses ke akun pembayaran cabang lain.', 403);
        }

        try {
            $gambarPath = $akunPembayaran->gambar_qris;
            $akunPembayaran->delete();

            if ($gambarPath && Storage::disk('public')->exists($gambarPath)) {
                Storage::disk('public')->delete($gambarPath);
            }

            return $this->ok(null, 'Akun QRIS berhasil dihapus.');
        } catch (QueryException $e) {
            return $this->fail(
                'Akun QRIS tidak dapat dihapus karena sudah tercatat pada riwayat pembayaran. Nonaktifkan saja statusnya.',
                422
            );
        }
    }

    private function formatAkun(AkunPembayaran $akun): array
    {
        return [
            'id' => $akun->id,
            'cabang_id' => $akun->cabang_id,
            'cabang' => $akun->relationLoaded('cabang') && $akun->cabang ? [
                'id' => $akun->cabang->id,
                'nama_cabang' => $akun->cabang->nama_cabang,
            ] : null,
            'metode' => $akun->metode,
            'nama_merchant' => $akun->nama_merchant,
            'gambar_qris' => $akun->gambar_qris,
            'gambar_qris_url' => $akun->gambar_qris ? asset('storage/' . $akun->gambar_qris) : null,
            'aktif' => (bool) $akun->aktif,
            'created_at' => $akun->created_at,
            'updated_at' => $akun->updated_at,
        ];
    }
}