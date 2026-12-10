@extends('layouts.owner')

@section('title', 'Tambah Kategori Menu')

@section('content')
<div class="page-head">
    <div>
        <p class="ws-eyebrow">Kategori Menu</p>
        <h1 class="ws-display-title">Tambah Kategori Menu</h1>
    </div>
    <a href="{{ route('owner.kategori-menu.index') }}" class="btn btn--ghost">&larr; Kembali</a>
</div>

<section class="ws-card" style="max-width: 560px;">
    <form action="{{ route('owner.kategori-menu.store') }}" method="POST">
        @csrf
        <div class="form-group">
            <label for="nama_kategori" class="form-label">Nama Kategori <span class="req">*</span></label>
            <input type="text" id="nama_kategori" name="nama_kategori" class="form-input" value="{{ old('nama_kategori') }}" placeholder="Contoh: Kopi, Non-Kopi, Makanan" required>
        </div>

        <div class="form-group">
            <label for="urutan" class="form-label">Urutan Tampil <span class="req">*</span></label>
            <input type="number" id="urutan" name="urutan" class="form-input ws-mono" value="{{ old('urutan', 1) }}" min="1" required>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn--primary">Simpan Kategori</button>
            <a href="{{ route('owner.kategori-menu.index') }}" class="btn btn--ghost">Batal</a>
        </div>
    </form>
</section>
@endsection
