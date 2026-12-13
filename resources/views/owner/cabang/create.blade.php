@extends('layouts.owner')

@section('title', 'Tambah Cabang')

@section('content')
<div class="page-head">
    <div>
        <p class="ws-eyebrow">Data Cabang</p>
        <h1 class="ws-display-title">Tambah Cabang Baru</h1>
    </div>
    <a href="{{ route('owner.cabang.index') }}" class="btn btn--ghost">&larr; Kembali</a>
</div>

<section class="ws-card" style="max-width: 640px;">
    <form action="{{ route('owner.cabang.store') }}" method="POST">
        @csrf
        <div class="form-grid">
            <div class="form-group">
                <label for="kode_cabang" class="form-label">Kode Cabang <span class="req">*</span></label>
                <input type="text" id="kode_cabang" name="kode_cabang" class="form-input ws-mono" value="{{ old('kode_cabang') }}" placeholder="Contoh: WS-PWT-02" required>
            </div>
            <div class="form-group">
                <label for="nama_cabang" class="form-label">Nama Cabang <span class="req">*</span></label>
                <input type="text" id="nama_cabang" name="nama_cabang" class="form-input" value="{{ old('nama_cabang') }}" required>
            </div>
        </div>

        <div class="form-group">
            <label for="alamat" class="form-label">Alamat Lengkap <span class="req">*</span></label>
            <textarea id="alamat" name="alamat" class="form-textarea" rows="3" required>{{ old('alamat') }}</textarea>
        </div>

        <input type="hidden" name="aktif" value="0">
        <label class="form-check">
            <input type="checkbox" name="aktif" value="1" @checked(old('aktif', '1') == '1')>
            <span>Cabang Aktif</span>
        </label>

        <div class="form-actions">
            <button type="submit" class="btn btn--primary">Simpan Cabang</button>
            <a href="{{ route('owner.cabang.index') }}" class="btn btn--ghost">Batal</a>
        </div>
    </form>
</section>
@endsection
