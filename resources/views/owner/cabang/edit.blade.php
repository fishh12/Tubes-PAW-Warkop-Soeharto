@extends('layouts.owner')

@section('title', 'Edit Cabang')

@section('content')
<div class="page-head">
    <div>
        <p class="ws-eyebrow">Data Cabang</p>
        <h1 class="ws-display-title">Edit Cabang</h1>
    </div>
    <a href="{{ route('owner.cabang.index') }}" class="btn btn--ghost">&larr; Kembali</a>
</div>

<section class="ws-card" style="max-width: 640px;">
    <form action="{{ route('owner.cabang.update', $cabang->id) }}" method="POST">
        @csrf
        @method('PUT')
        <div class="form-grid">
            <div class="form-group">
                <label for="kode_cabang" class="form-label">Kode Cabang <span class="req">*</span></label>
                <input type="text" id="kode_cabang" name="kode_cabang" class="form-input ws-mono" value="{{ old('kode_cabang', $cabang->kode_cabang) }}" required>
            </div>
            <div class="form-group">
                <label for="nama_cabang" class="form-label">Nama Cabang <span class="req">*</span></label>
                <input type="text" id="nama_cabang" name="nama_cabang" class="form-input" value="{{ old('nama_cabang', $cabang->nama_cabang) }}" required>
            </div>
        </div>

        <div class="form-group">
            <label for="alamat" class="form-label">Alamat Lengkap <span class="req">*</span></label>
            <textarea id="alamat" name="alamat" class="form-textarea" rows="3" required>{{ old('alamat', $cabang->alamat) }}</textarea>
        </div>

        <input type="hidden" name="aktif" value="0">
        <label class="form-check">
            <input type="checkbox" name="aktif" value="1" @checked(old('aktif', $cabang->aktif))>
            <span>Cabang Aktif</span>
        </label>

        <div class="form-actions">
            <button type="submit" class="btn btn--primary">Simpan Perubahan</button>
            <a href="{{ route('owner.cabang.index') }}" class="btn btn--ghost">Batal</a>
        </div>
    </form>
</section>
@endsection
