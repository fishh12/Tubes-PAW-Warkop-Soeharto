@extends('modul4.layout')

@section('title', 'Edit Supplier')

@section('content')
<div class="page-head">
    <div>
        <p class="ws-eyebrow">Pemasok Inventori</p>
        <h1 class="ws-display-title">Edit Supplier</h1>
    </div>
    <a href="{{ route('stok.supplier.index') }}" class="btn btn--ghost">&larr; Kembali</a>
</div>

<section class="ws-card" style="max-width: 640px;">
    <form method="POST" action="{{ route('stok.supplier.update', $supplierData->id) }}">
        @csrf
        @method('PUT')
        <div class="form-grid">
            <div class="form-group">
                <label for="nama" class="form-label">Nama Supplier <span class="req">*</span></label>
                <input id="nama" name="nama" type="text" class="form-input" maxlength="100" value="{{ old('nama', $supplierData->nama) }}" required>
            </div>
            <div class="form-group">
                <label for="kontak" class="form-label">Kontak</label>
                <input id="kontak" name="kontak" type="text" class="form-input ws-mono" maxlength="50" value="{{ old('kontak', $supplierData->kontak) }}">
            </div>
        </div>
        <div class="form-group">
            <label for="alamat" class="form-label">Alamat</label>
            <textarea id="alamat" name="alamat" class="form-textarea" maxlength="1000">{{ old('alamat', $supplierData->alamat) }}</textarea>
        </div>
        <div class="form-group">
            <label for="aktif" class="form-label">Status <span class="req">*</span></label>
            <select id="aktif" name="aktif" class="form-select" required>
                <option value="1" @selected(old('aktif', $supplierData->aktif ? '1' : '0') === '1')>Aktif</option>
                <option value="0" @selected(old('aktif', $supplierData->aktif ? '1' : '0') === '0')>Tidak aktif</option>
            </select>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn--primary">Simpan Perubahan</button>
            <a href="{{ route('stok.supplier.index') }}" class="btn btn--ghost">Batal</a>
        </div>
    </form>
</section>
@endsection
