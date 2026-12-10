@extends('layouts.owner')

@section('title', 'Tambah Meja')

@section('content')
<div class="page-head">
    <div>
        <p class="ws-eyebrow">Meja &amp; QR</p>
        <h1 class="ws-display-title">Tambah Meja Baru</h1>
    </div>
    <a href="{{ route('owner.meja.index') }}" class="btn btn--ghost">&larr; Kembali ke Daftar Meja</a>
</div>

<section class="ws-card" style="max-width: 640px;">
    <form action="{{ route('owner.meja.store') }}" method="POST">
        @csrf

        <div class="form-group">
            <label for="cabang_id" class="form-label">Cabang <span class="req">*</span></label>
            <select id="cabang_id" name="cabang_id" class="form-select" required>
                @foreach ($daftarCabang as $cabang)
                    <option value="{{ $cabang->id }}" @selected(old('cabang_id') == $cabang->id)>
                        {{ $cabang->kode_cabang }} - {{ $cabang->nama_cabang }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label for="nomor_meja" class="form-label">Nomor Meja <span class="req">*</span></label>
                <input type="text" id="nomor_meja" name="nomor_meja" class="form-input ws-mono" value="{{ old('nomor_meja') }}" placeholder="Contoh: IN-03 atau 13" maxlength="15" required>
                @error('nomor_meja') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group">
                <label for="area" class="form-label">Area Meja <span class="req">*</span></label>
                <select id="area" name="area" class="form-select" required>
                    <option value="indoor" @selected(old('area') === 'indoor')>Indoor</option>
                    <option value="outdoor" @selected(old('area') === 'outdoor')>Outdoor</option>
                </select>
            </div>
        </div>

        <input type="hidden" name="aktif" value="0">
        <label class="form-check">
            <input type="checkbox" name="aktif" value="1" @checked(old('aktif', '1') == '1')>
            <span>Status Meja Aktif (bisa dipindai pelanggan)</span>
        </label>

        <div class="form-actions">
            <button type="submit" class="btn btn--primary">Simpan &amp; Buat QR</button>
            <a href="{{ route('owner.meja.index') }}" class="btn btn--ghost">Batal</a>
        </div>
    </form>
</section>
@endsection
