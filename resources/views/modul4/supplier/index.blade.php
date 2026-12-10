@extends('modul4.layout')

@section('title', 'Supplier Bahan Baku')

@section('content')
<div class="page-head">
    <div>
        <p class="ws-eyebrow">Pemasok Inventori</p>
        <h1 class="ws-display-title">Daftar Supplier</h1>
    </div>
    <a href="{{ route('stok.supplier.create') }}" class="btn btn--primary">+ Tambah Supplier</a>
</div>

<form method="GET" action="{{ route('stok.supplier.index') }}" class="filter-bar">
    <div class="form-group">
        <label for="cari" class="form-label">Cari Nama atau Kontak</label>
        <input id="cari" name="cari" type="search" class="form-input" maxlength="100" value="{{ request('cari') }}" placeholder="Nama pemasok atau nomor kontak">
    </div>
    <div class="form-group">
        <label for="aktif" class="form-label">Status</label>
        <select id="aktif" name="aktif" class="form-select">
            <option value="">Semua</option>
            <option value="1" @selected(request('aktif') === '1')>Aktif</option>
            <option value="0" @selected(request('aktif') === '0')>Tidak aktif</option>
        </select>
    </div>
    <button type="submit" class="btn btn--espresso">Cari</button>
</form>

<div class="table-wrap">
    <table class="ws-table">
        <thead>
            <tr>
                <th>Nama Supplier</th>
                <th>Kontak</th>
                <th>Alamat</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($suppliers as $supplier)
                <tr>
                    <td><strong>{{ $supplier->nama }}</strong></td>
                    <td class="ws-mono">{{ $supplier->kontak ?? '-' }}</td>
                    <td>{{ $supplier->alamat ?? '-' }}</td>
                    <td>
                        <span class="badge {{ $supplier->aktif ? 'badge--ok' : 'badge--err' }}">
                            {{ $supplier->aktif ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </td>
                    <td>
                        <a href="{{ route('stok.supplier.edit', $supplier->id) }}" class="btn btn--outline btn--sm">Edit</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="empty-state">Tidak ada supplier ditemukan.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

{{ $suppliers->links() }}
@endsection
