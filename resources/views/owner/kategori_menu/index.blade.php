@extends('layouts.owner')

@section('title', 'Kelola Kategori Menu')

@section('content')
    <h2>Data Kategori Menu</h2>
    <p><a href="{{ route('owner.kategori-menu.create') }}">+ Tambah Kategori Baru</a></p>

    <table border="1" cellpadding="8" cellspacing="0">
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
                    <td>{{ $kategori->urutan }}</td>
                    <td>{{ $kategori->nama_kategori }}</td>
                    <td>{{ $kategori->menu_count }}</td>
                    <td>
                        <a href="{{ route('owner.kategori-menu.edit', $kategori->id) }}">Edit</a>
                        |
                        <form action="{{ route('owner.kategori-menu.destroy', $kategori->id) }}" method="POST" style="display:inline;" onsubmit="return confirm('Yakin ingin menghapus kategori ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4">Belum ada kategori menu.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
@endsection