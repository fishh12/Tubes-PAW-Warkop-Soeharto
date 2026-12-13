@extends('layouts.owner')

@section('title', 'Kelola Kategori Menu')

@section('content')
<div class="page-head">
    <div>
        <p class="ws-eyebrow">Struktur Katalog</p>
        <h1 class="ws-display-title">Kategori Menu</h1>
    </div>
    <a href="{{ route('owner.kategori-menu.create') }}" class="btn btn--primary">+ Tambah Kategori</a>
</div>

<div class="table-wrap">
    <table class="ws-table">
        <thead>
            <tr>
                <th>Urutan</th>
                <th>Nama Kategori</th>
                <th>Jumlah Menu</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($daftarKategori as $kategori)
                <tr>
                    <td class="num">{{ $kategori->urutan }}</td>
                    <td><strong>{{ $kategori->nama_kategori }}</strong></td>
                    <td class="num">{{ $kategori->menu_count }} menu</td>
                    <td>
                        <div class="table-actions">
                            <a href="{{ route('owner.kategori-menu.edit', $kategori->id) }}" class="btn btn--outline btn--sm">Edit</a>
                            <form action="{{ route('owner.kategori-menu.destroy', $kategori->id) }}" method="POST" style="margin: 0;" onsubmit="return confirm('Yakin ingin menghapus kategori ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn--danger btn--sm">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="empty-state">Belum ada kategori menu.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
