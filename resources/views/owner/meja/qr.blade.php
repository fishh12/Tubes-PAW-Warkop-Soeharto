@extends('layouts.owner')

@section('title', 'QR Code Meja ' . $meja->nomor_meja)

@section('content')
<div class="page-head no-print">
    <div>
        <p class="ws-eyebrow">Kartu Meja Siap Cetak</p>
        <h1 class="ws-display-title">QR Code Meja {{ $meja->nomor_meja }}</h1>
    </div>
    <div class="page-head__actions">
        <a href="{{ route('owner.meja.index') }}" class="btn btn--ghost">&larr; Kembali</a>
        <a href="{{ route('owner.meja.qr.download', $meja->id) }}" class="btn btn--outline">Unduh SVG</a>
        <button type="button" onclick="window.print()" class="btn btn--primary">Cetak Kartu QR</button>
    </div>
</div>

<article class="qr-card-print" aria-label="Kartu QR meja siap cetak">
    <p class="ws-eyebrow" style="color: var(--color-corten-deep);">Scan Untuk Pesan Mandiri</p>
    <h2 style="margin: 0; font-family: var(--font-display); font-size: 2rem; color: var(--color-corten);">warkop soeharto</h2>
    <p style="margin: 4px 0 0; font-weight: 700;">{{ $meja->cabang->nama_cabang ?? 'Warkop Soeharto' }}</p>
    <div style="margin-top: 8px;">
        <span class="badge badge--espresso ws-mono">MEJA {{ $meja->nomor_meja }} &middot; {{ strtoupper($meja->area) }}</span>
    </div>

    <div class="qr-card-print__svg">
        {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(220)->margin(0)->generate($urlOrder) !!}
    </div>

    <div class="ws-mono" style="font-size: 0.85rem; font-weight: 600;">{{ $meja->kode_qr }}</div>
    <div style="font-size: 0.74rem; color: var(--color-smoke); margin-top: 4px; overflow-wrap: anywhere;">{{ $urlOrder }}</div>
    <div class="no-print" style="margin-top: 14px;">
        <a href="{{ $urlOrder }}" target="_blank" rel="noopener" class="btn btn--ghost btn--sm">Buka Halaman Order Meja Ini</a>
    </div>
</article>
@endsection
