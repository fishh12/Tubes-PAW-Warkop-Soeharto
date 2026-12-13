@extends('modul4.layout')

@section('title', 'Tambah Bahan Baku')

@section('content')
<div class="page-head">
    <div>
        <p class="ws-eyebrow">Inventori Bahan</p>
        <h1 class="ws-display-title">Tambah Bahan Baku</h1>
    </div>
    <a href="{{ route('stok.bahan-baku.index') }}" class="btn btn--ghost">&larr; Kembali</a>
</div>

<section class="ws-card" style="max-width: 720px;">
    <form method="POST" action="{{ route('stok.bahan-baku.store') }}">
        @csrf

        @if (auth()->user()->role === 'owner')
            <div class="form-group">
                <label for="cabang_id" class="form-label">Cabang <span class="req">*</span></label>
                <select id="cabang_id" name="cabang_id" class="form-select" required>
                    @foreach ($cabangs as $cabang)
                        <option value="{{ $cabang->id }}" @selected(old('cabang_id') == $cabang->id)>{{ $cabang->nama_cabang }}</option>
                    @endforeach
                </select>
            </div>
        @else
            <input type="hidden" name="cabang_id" value="{{ auth()->user()->cabang_id }}">
        @endif

        <div class="form-grid">
            <div class="form-group">
                <label for="nama" class="form-label">Nama Bahan <span class="req">*</span></label>
                <input id="nama" name="nama" type="text" class="form-input" maxlength="100" value="{{ old('nama') }}" placeholder="Contoh: Susu UHT Full Cream" required>
            </div>
            <div class="form-group">
                <label for="kategori" class="form-label">Kategori <span class="req">*</span></label>
                <select id="kategori" name="kategori" class="form-select" required>
                    <option value="basah" @selected(old('kategori') === 'basah')>Basah</option>
                    <option value="kering" @selected(old('kategori') === 'kering')>Kering</option>
                </select>
            </div>
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label for="satuan" class="form-label">Satuan <span class="req">*</span></label>
                <input id="satuan" name="satuan" type="text" class="form-input" maxlength="20" value="{{ old('satuan') }}" placeholder="kg, liter, kaleng, pack" required>
            </div>
            <div class="form-group">
                <label for="aktif" class="form-label">Status <span class="req">*</span></label>
                <select id="aktif" name="aktif" class="form-select" required>
                    <option value="1" @selected(old('aktif', '1') === '1')>Aktif</option>
                    <option value="0" @selected(old('aktif') === '0')>Tidak aktif</option>
                </select>
            </div>
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label for="stok_awal" class="form-label">Stok Awal <span class="req">*</span></label>
                <input id="stok_awal" name="stok_awal" type="number" class="form-input ws-mono" min="0" step="0.01" value="{{ old('stok_awal', '0.00') }}" required>
            </div>
            <div class="form-group">
                <label for="batas_minimum" class="form-label">Batas Minimum Peringatan <span class="req">*</span></label>
                <input id="batas_minimum" name="batas_minimum" type="number" class="form-input ws-mono" min="0" step="0.01" value="{{ old('batas_minimum', '0.00') }}" required>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn--primary">Simpan Bahan Baku</button>
            <a href="{{ route('stok.bahan-baku.index') }}" class="btn btn--ghost">Batal</a>
        </div>
    </form>
</section>
@endsection
