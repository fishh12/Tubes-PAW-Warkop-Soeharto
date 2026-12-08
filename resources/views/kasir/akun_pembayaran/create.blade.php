@extends('layouts.kasir')

@section('title', 'Tambah Akun QRIS')

@section('content')
<section>
    <h2>Tambah Akun Pembayaran QRIS</h2>

    <form method="POST" action="{{ route('kasir.akun-pembayaran.store') }}" enctype="multipart/form-data">
        @csrf
        <div>
            <label for="nama_merchant">Nama Merchant QRIS</label>
            <input type="text" id="nama_merchant" name="nama_merchant" value="{{ old('nama_merchant') }}" placeholder="Contoh: Warkop Soeharto Gelora Indah" required>
        </div>

        <div>
            <label for="gambar_qris">Upload Gambar Kode QRIS (JPG/PNG/WEBP, maks 2MB)</label>
            <input type="file" id="gambar_qris" name="gambar_qris" accept="image/*" required>
        </div>

        <div>
            <label>
                <input type="checkbox" name="aktif" value="1" checked>
                Aktifkan akun QRIS ini untuk transaksi kasir
            </label>
        </div>

        <div>
            <button type="submit">Simpan</button>
            <a href="{{ route('kasir.akun-pembayaran.index') }}">Batal</a>
        </div>
    </form>
</section>
@endsection