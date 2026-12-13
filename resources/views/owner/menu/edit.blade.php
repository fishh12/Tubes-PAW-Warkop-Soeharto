@extends('layouts.owner')

@section('title', 'Edit Menu')

@section('content')
<div class="page-head">
    <div>
        <p class="ws-eyebrow">Kelola Menu</p>
        <h1 class="ws-display-title">Edit Menu: {{ $menu->nama_menu }}</h1>
    </div>
    <a href="{{ route('owner.menu.index') }}" class="btn btn--ghost">&larr; Kembali ke Daftar Menu</a>
</div>

<section class="ws-card" style="max-width: 760px;">
    <form action="{{ route('owner.menu.update', $menu->id) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="form-grid">
            <div class="form-group">
                <label for="nama_menu" class="form-label">Nama Menu <span class="req">*</span></label>
                <input type="text" id="nama_menu" name="nama_menu" class="form-input" value="{{ old('nama_menu', $menu->nama_menu) }}" required>
                @error('nama_menu') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group">
                <label for="kategori_id" class="form-label">Kategori Menu <span class="req">*</span></label>
                <select id="kategori_id" name="kategori_id" class="form-select" required>
                    @foreach ($daftarKategori as $kategori)
                        <option value="{{ $kategori->id }}" @selected(old('kategori_id', $menu->kategori_id) == $kategori->id)>
                            {{ $kategori->nama_kategori }}
                        </option>
                    @endforeach
                </select>
                @error('kategori_id') <span class="form-error">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label for="harga" class="form-label">Harga (Rp) <span class="req">*</span></label>
                <input type="number" id="harga" name="harga" class="form-input ws-mono" value="{{ old('harga', (int) $menu->harga) }}" min="0" step="500" required>
                @error('harga') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group">
                <label for="foto" class="form-label">Ganti Foto Menu (Opsional)</label>
                <input type="file" id="foto" name="foto" class="form-input" accept="image/jpeg,image/png,image/webp">
                @if ($menu->foto_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($menu->foto_path))
                    <img src="{{ asset('storage/' . $menu->foto_path) }}" alt="{{ $menu->nama_menu }}" class="menu-thumb" width="72" height="72" style="width: 72px; height: 72px; margin-top: 6px;">
                @endif
            </div>
        </div>

        <div class="form-group">
            <label for="deskripsi" class="form-label">Deskripsi &amp; Catatan Bahan Utama (Opsional)</label>
            <textarea id="deskripsi" name="deskripsi" class="form-textarea" rows="3">{{ old('deskripsi', $menu->deskripsi) }}</textarea>
        </div>

        <div style="display: flex; flex-wrap: wrap; gap: 20px;">
            <input type="hidden" name="tersedia" value="0">
            <label class="form-check">
                <input type="checkbox" name="tersedia" value="1" @checked(old('tersedia', $menu->tersedia))>
                <span>Tersedia Hari Ini</span>
            </label>

            <input type="hidden" name="aktif" value="0">
            <label class="form-check">
                <input type="checkbox" name="aktif" value="1" @checked(old('aktif', $menu->aktif))>
                <span>Menu Aktif Ditampilkan</span>
            </label>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn--primary">Simpan Perubahan</button>
            <a href="{{ route('owner.menu.index') }}" class="btn btn--ghost">Batal</a>
        </div>
    </form>
</section>
@endsection
