@extends('modul4.layout')
@section('title', 'Tambah Mutasi Stok')
@section('content')
<h1>Tambah Mutasi Stok</h1>

<form method="POST" action="{{ route('stok.mutasi.store') }}">
    @csrf
    <p>
        <label for="bahan_baku_id">Bahan baku</label><br>
        <select id="bahan_baku_id" name="bahan_baku_id" required>
            @foreach($bahans as $bahan)
                <option value="{{ $bahan->id }}" @selected(old('bahan_baku_id') == $bahan->id)>{{ $bahan->nama }} ({{ $bahan->stok }} {{ $bahan->satuan }})</option>
            @endforeach
        </select>
    </p>
    <p>
        <label for="jenis">Jenis mutasi</label><br>
        <select id="jenis" name="jenis" required>
            <option value="masuk" @selected(old('jenis') === 'masuk')>Masuk</option>
            <option value="keluar" @selected(old('jenis') === 'keluar')>Keluar</option>
            <option value="penyesuaian" @selected(old('jenis') === 'penyesuaian')>Penyesuaian</option>
        </select>
    </p>
    <p>
        <label for="jumlah">Jumlah</label><br>
        <input id="jumlah" name="jumlah" type="number" step="0.01" value="{{ old('jumlah') }}" required>
    </p>
    <p>
        <label for="supplier_id">Supplier (khusus masuk)</label><br>
        <select id="supplier_id" name="supplier_id">
            <option value="">Tanpa supplier</option>
            @foreach($suppliers as $supplier)
                <option value="{{ $supplier->id }}" @selected(old('supplier_id') == $supplier->id)>{{ $supplier->nama }}</option>
            @endforeach
        </select>
    </p>
    <p><label for="harga_beli">Harga beli (khusus masuk)</label><br><input id="harga_beli" name="harga_beli" type="number" min="0" step="0.01" value="{{ old('harga_beli') }}"></p>
    <p><label for="keterangan">Keterangan</label><br><textarea id="keterangan" name="keterangan" maxlength="500">{{ old('keterangan') }}</textarea></p>

    <p>
        <strong>Aturan:</strong>
        Masuk memakai jumlah positif. Keluar memakai jumlah positif dan tidak memakai supplier.
        Penyesuaian memakai delta positif atau negatif, bukan nilai stok akhir.
    </p>

    <button type="submit">Simpan Mutasi</button>
</form>
@endsection
