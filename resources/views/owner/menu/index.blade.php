@extends('layouts.owner')

@section('title', 'Kelola Menu')

@section('content')
<div class="page-head">
    <div>
        <p class="ws-eyebrow">Katalog Produk Warkop</p>
        <h1 class="ws-display-title">Kelola Menu</h1>
        <p class="page-head__sub">Tambah, ubah, hapus menu, atau tandai stok harian habis dalam satu klik.</p>
    </div>
    <div class="page-head__actions">
        <a href="{{ route('owner.kategori-menu.index') }}" class="btn btn--outline">Kelola Kategori</a>
        <a href="{{ route('owner.menu.create') }}" class="btn btn--primary">+ Tambah Menu Baru</a>
    </div>
</div>

<form method="GET" action="{{ route('owner.menu.index') }}" class="filter-bar" aria-label="Filter daftar menu">
    <div class="form-group">
        <label for="cari" class="form-label">Cari Nama Menu</label>
        <input type="search" id="cari" name="cari" class="form-input" value="{{ request('cari') }}" placeholder="Misal: Kopi Susu, Mie Goreng">
    </div>
    <div class="form-group">
        <label for="kategori_id" class="form-label">Kategori</label>
        <select id="kategori_id" name="kategori_id" class="form-select">
            <option value="">Semua kategori</option>
            @foreach ($daftarKategori as $kat)
                <option value="{{ $kat->id }}" @selected(request('kategori_id') == $kat->id)>{{ $kat->nama_kategori }}</option>
            @endforeach
        </select>
    </div>
    <button type="submit" class="btn btn--espresso">Filter</button>
    @if (request()->filled('cari') || request()->filled('kategori_id'))
        <a href="{{ route('owner.menu.index') }}" class="btn btn--ghost">Reset</a>
    @endif
</form>

<div class="table-wrap">
    <table class="ws-table">
        <thead>
            <tr>
                <th>No</th>
                <th>Foto</th>
                <th>Menu &amp; Kategori</th>
                <th>Harga</th>
                <th>Ketersediaan</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($daftarMenu as $index => $menu)
                <tr>
                    <td class="num">{{ $index + 1 }}</td>
                    <td>
                        @if ($menu->foto_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($menu->foto_path))
                            <img src="{{ asset('storage/' . $menu->foto_path) }}" alt="{{ $menu->nama_menu }}" class="menu-thumb" width="56" height="56">
                        @else
                            <span style="font-size: 0.78rem; color: var(--color-smoke);">Tanpa foto</span>
                        @endif
                    </td>
                    <td>
                        <strong>{{ $menu->nama_menu }}</strong>
                        <div style="font-size: 0.78rem; color: var(--color-smoke);">
                            {{ $menu->kategori->nama_kategori ?? '-' }}
                            @if ($menu->deskripsi)
                                &middot; {{ \Illuminate\Support\Str::limit($menu->deskripsi, 50) }}
                            @endif
                        </div>
                    </td>
                    <td class="num">Rp {{ number_format($menu->harga, 0, ',', '.') }}</td>
                    <td>
                        <span class="badge {{ $menu->tersedia ? 'badge--ok' : 'badge--err' }}">
                            {{ $menu->tersedia ? 'Tersedia' : 'Habis' }}
                        </span>
                    </td>
                    <td>
                        <span class="badge {{ $menu->aktif ? 'badge--neutral' : 'badge--warn' }}">
                            {{ $menu->aktif ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </td>
                    <td>
                        <div class="table-actions">
                            <form action="{{ route('owner.menu.toggle-tersedia', $menu->id) }}" method="POST" style="margin: 0;">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn {{ $menu->tersedia ? 'btn--ghost' : 'btn--outline' }} btn--sm">
                                    {{ $menu->tersedia ? 'Tandai Habis' : 'Tandai Tersedia' }}
                                </button>
                            </form>
                            <a href="{{ route('owner.menu.edit', $menu->id) }}" class="btn btn--outline btn--sm">Edit</a>
                            <form action="{{ route('owner.menu.destroy', $menu->id) }}" method="POST" style="margin: 0;" onsubmit="return confirm('Yakin ingin menghapus menu ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn--danger btn--sm">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="empty-state">
                        Belum ada data menu. Tambahkan menu pertama Anda untuk mulai menerima pesanan.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
