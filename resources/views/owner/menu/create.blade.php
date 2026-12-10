@extends('layouts.owner')

@section('title', 'Tambah Menu')

@section('content')
<div class="page-head">
    <div>
        <p class="ws-eyebrow">Kelola Menu</p>
        <h1 class="ws-display-title">Tambah Menu Baru</h1>
    </div>
    <a href="{{ route('owner.menu.index') }}" class="btn btn--ghost">&larr; Kembali ke Daftar Menu</a>
</div>

<section class="ws-card" style="max-width: 760px;">
    <form action="{{ route('owner.menu.store') }}" method="POST" enctype="multipart/form-data">
        @csrf

        <div class="form-grid">
            <div class="form-group">
                <label for="nama_menu" class="form-label">Nama Menu <span class="req">*</span></label>
                <input type="text" id="nama_menu" name="nama_menu" class="form-input" value="{{ old('nama_menu') }}" placeholder="Contoh: Kopi Susu Gula Aren" required>
                @error('nama_menu') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group">
                <label for="kategori_id" class="form-label">Kategori Menu <span class="req">*</span></label>
                <select id="kategori_id" name="kategori_id" class="form-select" required>
                    <option value="">Pilih kategori</option>
                    @foreach ($daftarKategori as $kategori)
                        <option value="{{ $kategori->id }}" @selected(old('kategori_id') == $kategori->id)>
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
                <input type="number" id="harga" name="harga" class="form-input ws-mono" value="{{ old('harga', 0) }}" min="0" step="500" required>
                @error('harga') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group">
                <label for="foto" class="form-label">Foto Menu (JPG/PNG/WEBP, maks 2MB)</label>
                <input type="file" id="foto" name="foto" class="form-input" accept="image/jpeg,image/png,image/webp">
                @error('foto') <span class="form-error">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="form-group">
            <label for="deskripsi" class="form-label">Deskripsi &amp; Catatan Bahan Utama (Opsional)</label>
            <textarea id="deskripsi" name="deskripsi" class="form-textarea" rows="3" placeholder="Contoh: Espresso robusta, susu kental manis, es batu (pencatatan mutasi stok bahan dikelola di menu Inventori)">{{ old('deskripsi') }}</textarea>
        </div>

        <div style="display: flex; flex-wrap: wrap; gap: 20px;">
            <input type="hidden" name="tersedia" value="0">
            <label class="form-check">
                <input type="checkbox" name="tersedia" value="1" @checked(old('tersedia', '1') == '1')>
                <span>Tersedia Hari Ini</span>
            </label>

            <input type="hidden" name="aktif" value="0">
            <label class="form-check">
                <input type="checkbox" name="aktif" value="1" @checked(old('aktif', '1') == '1')>
                <span>Menu Aktif Ditampilkan</span>
            </label>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn--primary">Simpan Menu</button>
            <a href="{{ route('owner.menu.index') }}" class="btn btn--ghost">Batal</a>
        </div>
    </form>
</section>
@endsection
