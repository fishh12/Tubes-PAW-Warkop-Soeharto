@extends('layouts.kasir')

@section('title', 'Edit Akun QRIS')

@section('content')
<section>
    <h2>Edit Akun Pembayaran QRIS</h2>

    <form method="POST" action="{{ route('kasir.akun-pembayaran.update', $akunPembayaran->id) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <div>
            <label for="nama_merchant">Nama Merchant QRIS</label>
            <input type="text" id="nama_merchant" name="nama_merchant" value="{{ old('nama_merchant', $akunPembayaran->nama_merchant) }}" required>
        </div>

        <div>
            <label for="gambar_qris">Ganti Gambar QRIS (Kosongkan jika tidak ingin mengubah)</label>
            <input type="file" id="gambar_qris" name="gambar_qris" accept="image/*">
            @if ($akunPembayaran->gambar_qris && \Illuminate\Support\Facades\Storage::disk('public')->exists($akunPembayaran->gambar_qris))
                <div>
                    <img src="{{ asset('storage/' . $akunPembayaran->gambar_qris) }}" alt="QRIS Saat Ini" width="120">
                </div>
            @endif
        </div>

        <div>
            <label>
                <input type="checkbox" name="aktif" value="1" {{ old('aktif', $akunPembayaran->aktif) ? 'checked' : '' }}>
                Akun QRIS Aktif
            </label>
        </div>

        <div>
            <button type="submit">Perbarui</button>
            <a href="{{ route('kasir.akun-pembayaran.index') }}">Batal</a>
        </div>
    </form>
</section>
@endsection