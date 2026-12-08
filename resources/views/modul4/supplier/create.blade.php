@extends('modul4.layout')
@section('title', 'Tambah Supplier')
@section('content')
<h1>Tambah Supplier</h1>

<form method="POST" action="{{ route('stok.supplier.store') }}">
    @csrf
    <p>
        <label for="nama">Nama</label><br>
        <input id="nama" name="nama" type="text" maxlength="100" value="{{ old('nama') }}" required>
    </p>
    <p>
        <label for="kontak">Kontak</label><br>
        <input id="kontak" name="kontak" type="text" maxlength="50" value="{{ old('kontak') }}">
    </p>
    <p>
        <label for="alamat">Alamat</label><br>
        <textarea id="alamat" name="alamat" maxlength="1000">{{ old('alamat') }}</textarea>
    </p>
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
