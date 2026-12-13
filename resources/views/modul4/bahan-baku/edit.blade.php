@extends('modul4.layout')

@section('title', 'Edit Bahan Baku')

@section('content')
<div class="page-head">
    <div>
        <p class="ws-eyebrow">Inventori Bahan</p>
        <h1 class="ws-display-title">Edit Bahan: {{ $bahan->nama }}</h1>
    </div>
    <a href="{{ route('stok.bahan-baku.index') }}" class="btn btn--ghost">&larr; Kembali</a>
</div>

<section class="ws-card" style="max-width: 720px;">
    <div class="alert alert--warn" role="note">
        Stok saat ini: <strong class="ws-mono">{{ number_format((float) $bahan->stok, 2, ',', '.') }} {{ $bahan->satuan }}</strong>.
        Untuk menambah atau mengurangi jumlah stok, gunakan menu <a href="{{ route('stok.mutasi.create') }}">Catat Mutasi Stok</a>.
    </div>

    <form method="POST" action="{{ route('stok.bahan-baku.update', $bahan->id) }}">
        @csrf
        @method('PUT')

        <div class="form-grid">
            <div class="form-group">
                <label for="nama" class="form-label">Nama Bahan <span class="req">*</span></label>
                <input id="nama" name="nama" type="text" class="form-input" maxlength="100" value="{{ old('nama', $bahan->nama) }}" required>
            </div>
            <div class="form-group">
                <label for="kategori" class="form-label">Kategori <span class="req">*</span></label>
                <select id="kategori" name="kategori" class="form-select" required>
                    <option value="basah" @selected(old('kategori', $bahan->kategori) === 'basah')>Basah</option>
                    <option value="kering" @selected(old('kategori', $bahan->kategori) === 'kering')>Kering</option>
                </select>
            </div>
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label for="satuan" class="form-label">Satuan <span class="req">*</span></label>
                <input id="satuan" name="satuan" type="text" class="form-input" maxlength="20" value="{{ old('satuan', $bahan->satuan) }}" @disabled($bahan->mutasiStok()->exists()) required>
                @if ($bahan->mutasiStok()->exists())
                    <input type="hidden" name="satuan" value="{{ $bahan->satuan }}">
                    <span class="form-help">Satuan dikunci karena bahan sudah memiliki riwayat mutasi.</span>
                @endif
            </div>
            <div class="form-group">
                <label for="batas_minimum" class="form-label">Batas Minimum <span class="req">*</span></label>
                <input id="batas_minimum" name="batas_minimum" type="number" class="form-input ws-mono" min="0" step="0.01" value="{{ old('batas_minimum', $bahan->batas_minimum) }}" required>
            </div>
        </div>

        <div class="form-group">
            <label for="aktif" class="form-label">Status <span class="req">*</span></label>
            <select id="aktif" name="aktif" class="form-select" required>
                <option value="1" @selected(old('aktif', $bahan->aktif ? '1' : '0') === '1')>Aktif</option>
                <option value="0" @selected(old('aktif', $bahan->aktif ? '1' : '0') === '0')>Tidak aktif</option>
            </select>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn--primary">Simpan Perubahan</button>
            <a href="{{ route('stok.bahan-baku.index') }}" class="btn btn--ghost">Batal</a>
        </div>
    </form>
</section>
@endsection
