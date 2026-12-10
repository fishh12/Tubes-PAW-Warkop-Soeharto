@extends('modul4.layout')

@section('title', 'Detail Shift #' . $shiftData->id)

@section('content')
<div class="page-head">
    <div>
        <p class="ws-eyebrow">Rekonsiliasi Shift Kasir</p>
        <h1 class="ws-display-title">Detail Shift #{{ $shiftData->id }}</h1>
    </div>
    <a href="{{ route('shift.index') }}" class="btn btn--ghost">&larr; Kembali ke Riwayat Shift</a>
</div>

<section class="metric-grid">
    <article class="metric-card">
        <div class="metric-card__label">Modal Awal</div>
        <div class="metric-card__val">Rp {{ number_format((float) $shiftData->modal_awal, 0, ',', '.') }}</div>
    </article>
    <article class="metric-card">
        <div class="metric-card__label">Total Tunai Sistem</div>
        <div class="metric-card__val">Rp {{ number_format((float) $shiftData->total_tunai_sistem, 0, ',', '.') }}</div>
    </article>
    <article class="metric-card">
        <div class="metric-card__label">Total QRIS Sistem</div>
        <div class="metric-card__val">Rp {{ number_format((float) $shiftData->total_qris_sistem, 0, ',', '.') }}</div>
    </article>
    @if ($shiftData->status === 'tutup')
        <article class="metric-card">
            <div class="metric-card__label">Selisih Kas</div>
            <div class="metric-card__val" style="color: {{ (float) $shiftData->selisih_kas < 0 ? 'var(--status-err-ink)' : 'var(--status-ok-ink)' }};">
                Rp {{ number_format((float) $shiftData->selisih_kas, 0, ',', '.') }}
            </div>
        </article>
    @endif
</section>

<div class="panel-grid-2">
    <section class="ws-card">
        <div class="ws-card__head">
            <h2 class="ws-card__title">Informasi Shift</h2>
            <span class="badge {{ $shiftData->status === 'buka' ? 'badge--ok' : 'badge--neutral' }}">{{ ucfirst($shiftData->status) }}</span>
        </div>
        <div class="table-wrap" style="border: none;">
            <table class="ws-table">
                <tbody>
                    <tr><th>Cabang</th><td>{{ $shiftData->cabang?->nama_cabang ?? '-' }}</td></tr>
                    <tr><th>Kasir</th><td><strong>{{ $shiftData->kasir?->nama ?? '-' }}</strong></td></tr>
                    <tr><th>Waktu Buka</th><td class="num">{{ $shiftData->waktu_buka?->format('d-m-Y H:i') }}</td></tr>
                    <tr><th>Waktu Tutup</th><td class="num">{{ $shiftData->waktu_tutup?->format('d-m-Y H:i') ?? '-' }}</td></tr>
                    @if ($shiftData->status === 'tutup')
                        <tr><th>Kas Tunai Fisik</th><td class="num">Rp {{ number_format((float) $shiftData->kas_tunai_fisik, 0, ',', '.') }}</td></tr>
                    @endif
                    <tr><th>Catatan</th><td>{{ $shiftData->catatan ?? '-' }}</td></tr>
                </tbody>
            </table>
        </div>
    </section>

    @if (auth()->user()->role === 'kasir' && $shiftData->status === 'buka' && $shiftData->kasir_id === auth()->id())
        <section class="ws-card">
            <div class="ws-card__head">
                <h2 class="ws-card__title">Tutup Shift &amp; Hitung Kas</h2>
            </div>
            <form method="POST" action="{{ route('shift.close', $shiftData->id) }}">
                @csrf
                <div class="form-group">
                    <label for="kas_tunai_fisik" class="form-label">Kas Tunai Fisik di Laci (Rp) <span class="req">*</span></label>
                    <input id="kas_tunai_fisik" name="kas_tunai_fisik" type="number" class="form-input ws-mono" min="0" step="0.01" value="{{ old('kas_tunai_fisik', '0.00') }}" required>
                </div>
                <div class="form-group">
                    <label for="catatan_tutup" class="form-label">Catatan Penutupan</label>
                    <textarea id="catatan_tutup" name="catatan" class="form-textarea" maxlength="500">{{ old('catatan') }}</textarea>
                </div>
                <button type="submit" class="btn btn--primary btn--full">Tutup Shift &amp; Simpan Rekap</button>
            </form>
        </section>
    @endif
</div>
@endsection
