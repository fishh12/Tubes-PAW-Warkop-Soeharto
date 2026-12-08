<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\AkunPembayaran;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class AkunPembayaranController extends Controller
{
    public function index()
    {
        $cabangId = Auth::user()->cabang_id;

        $akunList = AkunPembayaran::with('cabang')
            ->where('cabang_id', $cabangId)
            ->orderByDesc('aktif')
            ->orderByDesc('id')
            ->get();

        return view('kasir.akun_pembayaran.index', compact('akunList'));
    }

    public function create()
    {
        return view('kasir.akun_pembayaran.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_merchant' => ['required', 'string', 'max:100'],
            'gambar_qris' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        $path = $request->file('gambar_qris')->store('qris', 'public');

        AkunPembayaran::create([
            'cabang_id' => Auth::user()->cabang_id,
            'metode' => 'qris_statis',
            'nama_merchant' => $validated['nama_merchant'],
            'gambar_qris' => $path,
            'aktif' => $request->boolean('aktif'),
        ]);

        return redirect()
            ->route('kasir.akun-pembayaran.index')
            ->with('success', 'Akun pembayaran QRIS berhasil ditambahkan.');
    }

    public function edit(AkunPembayaran $akunPembayaran)
    {
        abort_if($akunPembayaran->cabang_id !== Auth::user()->cabang_id, 403);

        return view('kasir.akun_pembayaran.edit', compact('akunPembayaran'));
    }

    public function update(Request $request, AkunPembayaran $akunPembayaran)
    {
        abort_if($akunPembayaran->cabang_id !== Auth::user()->cabang_id, 403);

        $validated = $request->validate([
            'nama_merchant' => ['required', 'string', 'max:100'],
            'gambar_qris' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        $path = $akunPembayaran->gambar_qris;

        if ($request->hasFile('gambar_qris')) {
            if ($path && Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
            $path = $request->file('gambar_qris')->store('qris', 'public');
        }

        $akunPembayaran->update([
            'nama_merchant' => $validated['nama_merchant'],
            'gambar_qris' => $path,
            'aktif' => $request->boolean('aktif'),
        ]);

        return redirect()
            ->route('kasir.akun-pembayaran.index')
            ->with('success', 'Data akun QRIS berhasil diperbarui.');
    }

    public function destroy(AkunPembayaran $akunPembayaran)
    {
        abort_if($akunPembayaran->cabang_id !== Auth::user()->cabang_id, 403);

        try {
            $gambarPath = $akunPembayaran->gambar_qris;
            $akunPembayaran->delete();

            if ($gambarPath && Storage::disk('public')->exists($gambarPath)) {
                Storage::disk('public')->delete($gambarPath);
            }

            return redirect()
                ->route('kasir.akun-pembayaran.index')
                ->with('success', 'Akun QRIS berhasil dihapus.');
        } catch (QueryException $e) {
            return redirect()
                ->route('kasir.akun-pembayaran.index')
                ->withErrors(['delete' => 'Akun QRIS tidak dapat dihapus karena sudah tercatat pada riwayat pembayaran. Nonaktifkan saja statusnya.']);
        }
    }
}