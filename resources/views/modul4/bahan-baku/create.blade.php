@extends('modul4.layout')
@section('title', 'Tambah Bahan Baku')
@section('content')
<h1>Tambah Bahan Baku</h1>

<form method="POST" action="{{ route('stok.bahan-baku.store') }}">
    @csrf
    @if(auth()->user()->role === 'owner')
        <p>
            <label for="cabang_id">Cabang</label><br>
            <select id="cabang_id" name="cabang_id" required>
                @foreach($cabangs as $cabang)
                    <option value="{{ $cabang->id }}" @selected(old('cabang_id') == $cabang->id)>{{ $cabang->nama_cabang }}</option>
                @endforeach
            </select>
        </p>
    @else
        <input type="hidden" name="cabang_id" value="{{ auth()->user()->cabang_id }}">
    @endif
    <p><label for="nama">Nama</label><br><input id="nama" name="nama" type="text" maxlength="100" value="{{ old('nama') }}" required></p>
    <p>
        <label for="kategori">Kategori</label><br>
        <select id="kategori" name="kategori" required>
            <option value="basah" @selected(old('kategori') === 'basah')>Basah</option>
            <option value="kering" @selected(old('kategori') === 'kering')>Kering</option>
        </select>
    </p>
    <p><label for="satuan">Satuan</label><br><input id="satuan" name="satuan" type="text" maxlength="20" value="{{ old('satuan') }}" required></p>
    <p><label for="batas_minimum">Batas minimum</label><br><input id="batas_minimum" name="batas_minimum" type="number" min="0" step="0.01" value="{{ old('batas_minimum', '0.00') }}" required></p>
    <p><label for="stok_awal">Stok awal</label><br><input id="stok_awal" name="stok_awal" type="number" min="0" step="0.01" value="{{ old('stok_awal', '0.00') }}" required></p>
    <p>
        <label for="aktif">Status</label><br>
        <select id="aktif" name="aktif" required>
            <option value="1" @selected(old('aktif', '1') === '1')>Aktif</option>
            <option value="0" @selected(old('aktif') === '0')>Tidak aktif</option>
        </select>
    </p>
    <button type="submit">Simpan</button>
</form>
@endsection
