@extends('modul4.layout')

@section('title', 'Buka Shift Kasir')

@section('content')
<div class="page-head">
    <div>
        <p class="ws-eyebrow">Kasir POS</p>
        <h1 class="ws-display-title">Buka Shift Baru</h1>
    </div>
    <a href="{{ route('shift.index') }}" class="btn btn--ghost">&larr; Kembali</a>
</div>

<section class="ws-card" style="max-width: 580px;">
    <form method="POST" action="{{ route('shift.store') }}">
        @csrf
        <div class="form-group">
            <label for="modal_awal" class="form-label">Modal Awal Laci Kasir (Rp) <span class="req">*</span></label>
            <input id="modal_awal" name="modal_awal" type="number" class="form-input ws-mono" min="0" step="0.01" value="{{ old('modal_awal', '0.00') }}" required>
        </div>

        <div class="form-group">
            <label for="catatan" class="form-label">Catatan Shift (Opsional)</label>
            <textarea id="catatan" name="catatan" class="form-textarea" maxlength="500" placeholder="Misal: Shift pagi / uang receh lengkap">{{ old('catatan') }}</textarea>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn--primary">Buka Shift Sekarang</button>
            <a href="{{ route('shift.index') }}" class="btn btn--ghost">Batal</a>
        </div>
    </form>
</section>
@endsection
