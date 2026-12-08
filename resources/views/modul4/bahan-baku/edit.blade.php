@extends('modul4.layout')
@section('title', 'Edit Bahan Baku')
@section('content')
<h1>Edit Bahan Baku</h1>

<form method="POST" action="{{ route('stok.bahan-baku.update', $bahan->id) }}">
    @csrf
    @method('PUT')
    <p><label for="nama">Nama</label><br><input id="nama" name="nama" type="text" maxlength="100" value="{{ old('nama', $bahan->nama) }}" required></p>
    <p>
        <label for="kategori">Kategori</label><br>
        <select id="kategori" name="kategori" required>
            <option value="basah" @selected(old('kategori', $bahan->kategori) === 'basah')>Basah</option>
            <option value="kering" @selected(old('kategori', $bahan->kategori) === 'kering')>Kering</option>
        </select>
    </p>
    <p>
        <label for="satuan">Satuan</label><br>
        <input id="satuan" name="satuan" type="text" maxlength="20" value="{{ old('satuan', $bahan->satuan) }}" @disabled($bahan->mutasiStok()->exists()) required>
        @if($bahan->mutasiStok()->exists())
            <input type="hidden" name="satuan" value="{{ $bahan->satuan }}">
            <br><small>Satuan dikunci karena bahan sudah memiliki riwayat mutasi.</small>
        @endif
    </p>
    <p><label for="batas_minimum">Batas minimum</label><br><input id="batas_minimum" name="batas_minimum" type="number" min="0" step="0.01" value="{{ old('batas_minimum', $bahan->batas_minimum) }}" required></p>
    <p>Stok saat ini: {{ number_format((float) $bahan->stok, 2, ',', '.') }} {{ $bahan->satuan }} (stok tidak diubah lewat formulir ini)</p>
    <p>
        <label for="aktif">Status</label><br>
        <select id="aktif" name="aktif" required>
            <option value="1" @selected(old('aktif', $bahan->aktif ? '1' : '0') === '1')>Aktif</option>
            <option value="0" @selected(old('aktif', $bahan->aktif ? '1' : '0') === '0')>Tidak aktif</option>
        </select>
    </p>
    <button type="submit">Simpan Perubahan</button>
</form>
@endsection
