@extends('layouts.owner')

@section('title', 'Kelola Menu')

@section('content')
    <h2>Daftar Menu</h2>
    <p><a href="{{ route('owner.menu.create') }}">+ Tambah Menu Baru</a></p>

    <table border="1" cellpadding="8" cellspacing="0">
        <thead>
            <tr>
                <th>No</th>
                <th>Foto</th>
                <th>Kategori</th>
                <th>Nama Menu</th>
                <th>Harga</th>
                <th>Stok Harian</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($daftarMenu as $index => $menu)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>
                        @if ($menu->foto_path)
                            <img src="{{ asset('storage/' . $menu->foto_path) }}" alt="{{ $menu->nama_menu }}" width="60">
                        @else
                            -
                        @endif
                    </td>
                    <td>{{ $menu->kategori->nama_kategori ?? '-' }}</td>
                    <td>{{ $menu->nama_menu }}</td>
                    <td>Rp {{ number_format($menu->harga, 0, ',', '.') }}</td>
                    <td>{{ $menu->tersedia ? 'Tersedia' : 'Habis' }}</td>
                    <td>{{ $menu->aktif ? 'Aktif' : 'Nonaktif' }}</td>
                    <td>
                        <a href="{{ route('owner.menu.edit', $menu->id) }}">Edit</a>
                        |
                        <form action="{{ route('owner.menu.destroy', $menu->id) }}" method="POST" style="display:inline;" onsubmit="return confirm('Yakin ingin menghapus menu ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8">Belum ada data menu.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
@endsection