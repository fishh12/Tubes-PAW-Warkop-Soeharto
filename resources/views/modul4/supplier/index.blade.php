@extends('modul4.layout')
@section('title', 'Supplier')
@section('content')
<h1>Supplier</h1>

<p><a href="{{ route('stok.supplier.create') }}">Tambah Supplier</a></p>

<form method="GET" action="{{ route('stok.supplier.index') }}">
    <p>
        <label for="cari">Cari nama atau kontak</label><br>
        <input id="cari" name="cari" type="text" maxlength="100" value="{{ request('cari') }}">
    </p>
    <p>
        <label for="aktif">Status</label><br>
        <select id="aktif" name="aktif">
            <option value="">Semua</option>
            <option value="1" @selected(request('aktif') === '1')>Aktif</option>
            <option value="0" @selected(request('aktif') === '0')>Tidak aktif</option>
        </select>
    </p>
    <button type="submit">Cari</button>
</form>

<table border="1" cellpadding="5" cellspacing="0">
    <thead>
        <tr>
            <th>Nama</th>
            <th>Kontak</th>
            <th>Alamat</th>
            <th>Status</th>
            <th>Aksi</th>
        </tr>
    </thead>
    <tbody>
        @forelse($suppliers as $supplier)
            <tr>
                <td>{{ $supplier->nama }}</td>
                <td>{{ $supplier->kontak ?? '-' }}</td>
                <td>{{ $supplier->alamat ?? '-' }}</td>
                <td>{{ $supplier->aktif ? 'Aktif' : 'Tidak aktif' }}</td>
                <td><a href="{{ route('stok.supplier.edit', $supplier->id) }}">Edit</a></td>
            </tr>
        @empty
            <tr><td colspan="5">Tidak ada supplier.</td></tr>
        @endforelse
    </tbody>
</table>

{{ $suppliers->links() }}
@endsection
