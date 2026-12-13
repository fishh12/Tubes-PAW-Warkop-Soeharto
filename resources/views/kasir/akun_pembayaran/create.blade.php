@extends('layouts.kasir')

@section('title', 'Tambah Akun QRIS')

@section('content')
<div style="max-width: 640px;">
    <p class="ws-eyebrow">Pengaturan Pembayaran</p>
    <h1 class="ws-display-title" style="margin-bottom: var(--sp-5);">Tambah Akun QRIS Statis</h1>

    <section class="ws-card">
        <form method="POST" action="{{ route('kasir.akun-pembayaran.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="form-group">
                <label for="nama_merchant" class="form-label">Nama Merchant QRIS <span class="req">*</span></label>
                <input type="text" id="nama_merchant" name="nama_merchant" class="form-input" value="{{ old('nama_merchant') }}" placeholder="Contoh: Warkop Soeharto Gelora Indah" required>
                @error('nama_merchant') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group">
                <label for="gambar_qris" class="form-label">Gambar Kode QRIS (JPG/PNG/WEBP, maks 2MB) <span class="req">*</span></label>
                <input type="file" id="gambar_qris" name="gambar_qris" class="form-input" accept="image/*" required>
                @error('gambar_qris') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <label class="form-check">
                <input type="checkbox" name="aktif" value="1" checked>
                <span>Aktifkan akun QRIS ini untuk transaksi kasir</span>
            </label>

            <div class="form-actions">
                <button type="submit" class="btn btn--primary">Simpan Akun QRIS</button>
                <a href="{{ route('kasir.akun-pembayaran.index') }}" class="btn btn--ghost">Batal</a>
            </div>
        </form>
    </section>
</div>
@endsection
