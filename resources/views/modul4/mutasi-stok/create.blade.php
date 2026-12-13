@extends('modul4.layout')

@section('title', 'Catat Mutasi Stok')

@section('content')
<div class="page-head">
    <div>
        <p class="ws-eyebrow">Perubahan Stok Bahan</p>
        <h1 class="ws-display-title">Catat Mutasi Stok</h1>
    </div>
    <a href="{{ route('stok.mutasi.index') }}" class="btn btn--ghost">&larr; Kembali ke Riwayat</a>
</div>

<section class="ws-card" style="max-width: 720px;">
    <div class="alert alert--warn" role="note" style="font-size: 0.84rem;">
        <strong>Aturan pencatatan:</strong> Masuk dan Keluar menggunakan angka positif (Supplier &amp; Harga Beli khusus Masuk). Penyesuaian menggunakan selisih positif atau negatif.
    </div>

    <form method="POST" action="{{ route('stok.mutasi.store') }}">
        @csrf

        <div class="form-grid">
            <div class="form-group">
                <label for="bahan_baku_id" class="form-label">Bahan Baku <span class="req">*</span></label>
                <select id="bahan_baku_id" name="bahan_baku_id" class="form-select" required>
                    @foreach ($bahans as $bahan)
                        <option value="{{ $bahan->id }}" @selected(old('bahan_baku_id') == $bahan->id)>
                            {{ $bahan->nama }} (stok: {{ $bahan->stok }} {{ $bahan->satuan }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label for="jenis" class="form-label">Jenis Mutasi <span class="req">*</span></label>
                <select id="jenis" name="jenis" class="form-select" required>
                    <option value="masuk" @selected(old('jenis') === 'masuk')>Masuk (Tambah Stok)</option>
                    <option value="keluar" @selected(old('jenis') === 'keluar')>Keluar (Pemakaian)</option>
                    <option value="penyesuaian" @selected(old('jenis') === 'penyesuaian')>Penyesuaian (Opname)</option>
                </select>
            </div>
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label for="jumlah" class="form-label">Jumlah <span class="req">*</span></label>
                <input id="jumlah" name="jumlah" type="number" class="form-input ws-mono" step="0.01" value="{{ old('jumlah') }}" required>
            </div>
            <div class="form-group">
                <label for="harga_beli" class="form-label">Harga Beli (Khusus Masuk)</label>
                <input id="harga_beli" name="harga_beli" type="number" class="form-input ws-mono" min="0" step="0.01" value="{{ old('harga_beli') }}">
            </div>
        </div>

        <div class="form-group">
            <label for="supplier_id" class="form-label">Supplier (Khusus Masuk)</label>
            <select id="supplier_id" name="supplier_id" class="form-select">
                <option value="">Tanpa supplier</option>
                @foreach ($suppliers as $supplier)
                    <option value="{{ $supplier->id }}" @selected(old('supplier_id') == $supplier->id)>{{ $supplier->nama }}</option>
                @endforeach
            </select>
        </div>

        <div class="form-group">
            <label for="keterangan" class="form-label">Keterangan</label>
            <textarea id="keterangan" name="keterangan" class="form-textarea" maxlength="500" placeholder="Contoh: Menambahkan stok susu pagi / pemakaian shift siang">{{ old('keterangan') }}</textarea>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn--primary">Simpan Mutasi Stok</button>
            <a href="{{ route('stok.mutasi.index') }}" class="btn btn--ghost">Batal</a>
        </div>
    </form>
</section>
@endsection
