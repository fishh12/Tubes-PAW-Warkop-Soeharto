@extends('layouts.kasir')

@section('title', 'Dashboard POS Kasir')

@section('content')
@php
    $statusLabel = [
        'menunggu_pembayaran' => ['Menunggu Dibayar', 'badge--warn'],
        'dibayar'             => ['Dibayar', 'badge--corten'],
        'diproses'            => ['Diproses', 'badge--warn'],
        'siap'                => ['Siap Diambil', 'badge--ok'],
        'selesai'             => ['Selesai', 'badge--ok'],
        'dibatalkan'          => ['Dibatalkan', 'badge--err'],
    ];
    $cartCount = collect($cart)->sum('jumlah');
    $promoAktifList =$promoAktifList ?? collect();
    $pesananAktifPerMeja =$pesananAktifPerMeja ?? collect();
@endphp

<style>
    .kasir-floor-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(96px, 1fr));
        gap: 8px;
    }
    .kasir-floor-cell {
        min-height: 86px;
        border: 1px dashed var(--color-driftwood);
        border-radius: 8px;
        padding: 6px;
        background: rgba(255, 255, 255, 0.55);
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }
    .kasir-meja-card {
        border-radius: 6px;
        padding: 8px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 6px;
        height: 100%;
        border: 1.5px solid var(--color-driftwood);
        background: #ffffff;
    }
    .kasir-meja-card--kosong {
        background: #f0fdf4;
        border-color: var(--status-ok-ink, #166534);
    }
    .kasir-meja-card--terisi {
        background: #fff7ed;
        border-color: var(--color-corten, #c2410c);
    }
</style>

{{-- Status Shift Kasir --}}
<section @class(['shift-bar', 'shift-bar--warn' => ! $shiftAktif]) aria-label="Status shift kasir">
    @if ($shiftAktif)
        <div class="shift-bar__meta">
            <span class="badge badge--ok">Shift Buka</span>
            <span>ID <strong class="ws-mono">#{{ $shiftAktif->id }}</strong></span>
            <span>Dibuka: <strong class="ws-mono">{{ $shiftAktif->waktu_buka }}</strong></span>
            <span>Modal Awal: <strong class="ws-mono">Rp {{ number_format($shiftAktif->modal_awal, 0, ',', '.') }}</strong></span>
        </div>
        <a href="{{ route('shift.show', $shiftAktif->id) }}" class="btn btn--outline btn--sm">Kelola / Tutup Shift</a>
    @else
        <div class="shift-bar__meta">
            <span class="badge badge--warn">Shift Belum Dibuka</span>
            <span>Buka shift terlebih dahulu agar Anda dapat memverifikasi pembayaran pelanggan.</span>
        </div>
        <a href="{{ route('shift.create') }}" class="btn btn--primary btn--sm">Buka Shift Sekarang</a>
    @endif
</section>

<div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-end; gap: 12px; margin-bottom: var(--sp-4);">
    <div>
        <p class="ws-eyebrow">Meja Kasir &amp; Verifikasi Pembayaran</p>
        <h1 class="ws-display-title">Workspace POS Kasir</h1>
    </div>
    <a href="{{ route('kasir.dashboard') }}" class="btn btn--ghost btn--sm">Muat Ulang Antrean</a>
</div>

{{-- Tab Navigasi Workspace Kasir --}}
<div class="pos-tabs" role="tablist" aria-label="Bagian operasional kasir">
    <button type="button" class="pos-tab" role="tab" id="tab-antrean" aria-controls="panel-antrean" aria-selected="{{ $cartCount === 0 ? 'true' : 'false' }}">
        Pembayaran Masuk
        <span class="pos-tab__count">{{ $tagihanMenunggu->count() }}</span>
    </button>
    <button type="button" class="pos-tab" role="tab" id="tab-semua" aria-controls="panel-semua" aria-selected="false">
        Semua Pesanan Hari