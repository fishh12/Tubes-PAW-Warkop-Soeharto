@extends('layouts.kasir')

@section('title', 'Edit Akun QRIS')

@section('content')
<div style="max-width: 640px;">
    <p class="ws-eyebrow">Pengaturan Pembayaran</p>
    <h1 class="ws-display-title" style="margin-bottom: var(--sp-5);">Edit Akun QRIS Statis</h1>

    <section class="ws-card">
        <form method="POST" action="{{ route('kasir.akun-pembayaran.update', $akunPembayaran->id) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="form-group">
                <label for="nama_merchant" class="form-label">Nama Merchant QRIS <span class="req">*</span></label>
                <input type="text" id="nama_merchant" name="nama_merchant" class="form-input" value="{{ old('nama_merchant', $akunPembayaran->nama_merchant) }}" required>
                @error('nama_merchant') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group">
                <label for="gambar_qris" class="form-label">Ganti Gambar QRIS (Kosongkan jika tidak diubah)</label>
                <input type="file" id="gambar_qris" name="gambar_qris" class="form-input" accept="image/*">
                @if ($akunPembayaran->gambar_qris && \Illuminate\Support\Facades\Storage::disk('public')->exists($akunPembayaran->gambar_qris))
                    <img src="{{ asset('storage/' . $akunPembayaran->gambar_qris) }}" alt="QRIS {{ $akunPembayaran->nama_merchant }}" width="130" height="130" style="margin-top: 8px; object-fit: contain; border: 1px solid var(--color-driftwood);">
                @endif
            </div>

            <label class="form-check">
                <input type="checkbox" name="aktif" value="1" @checked(old('aktif', $akunPembayaran->aktif))>
                <span>Akun QRIS Aktif</span>
            </label>

            <div class="form-actions">
                <button type="submit" class="btn btn--primary">Simpan Perubahan</button>
                <a href="{{ route('kasir.akun-pembayaran.index') }}" class="btn btn--ghost">Batal</a>
            </div>
        </form>
    </section>
</div>
@endsection
