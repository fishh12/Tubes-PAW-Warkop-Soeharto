@extends('modul4.layout')
@section('title', 'Edit Supplier')
@section('content')
<h1>Edit Supplier</h1>

<form method="POST" action="{{ route('stok.supplier.update', $supplierData->id) }}">
    @csrf
    @method('PUT')
    <p>
        <label for="nama">Nama</label><br>
        <input id="nama" name="nama" type="text" maxlength="100" value="{{ old('nama', $supplierData->nama) }}" required>
    </p>
    <p>
        <label for="kontak">Kontak</label><br>
        <input id="kontak" name="kontak" type="text" maxlength="50" value="{{ old('kontak', $supplierData->kontak) }}">
    </p>
    <p>
        <label for="alamat">Alamat</label><br>
        <textarea id="alamat" name="alamat" maxlength="1000">{{ old('alamat', $supplierData->alamat) }}</textarea>
    </p>
    <p>
        <label for="aktif">Status</label><br>
        <select id="aktif" name="aktif" required>
            <option value="1" @selected(old('aktif', $supplierData->aktif ? '1' : '0') === '1')>Aktif</option>
            <option value="0" @selected(old('aktif', $supplierData->aktif ? '1' : '0') === '0')>Tidak aktif</option>
        </select>
    </p>
    <button type="submit">Simpan Perubahan</button>
</form>
@endsection
