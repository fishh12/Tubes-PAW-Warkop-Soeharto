@extends('layouts.owner')

@section('title', 'Dashboard Owner')

@section('content')
@php
    $maxJam = max(1, (int) ($penjualanPerJam->max('jumlah_pesanan') ?? 1));
    $maxMenu = max(1, (int) ($menuTerlaris->max('total_terjual') ?? 1));
    $statusLabel = [
        'menunggu_pembayaran' => ['Menunggu Bayar', 'badge--warn'],
        'dibayar'             => ['Dibayar', 'badge--corten'],
        'diproses'            => ['Diproses', 'badge--warn'],
        'siap'                => ['Siap Diambil', 'badge--ok'],
        'selesai'             => ['Selesai', 'badge--ok'],
        'dibatalkan'          => ['Dibatalkan', 'badge--err'],
    ];
@endphp

<div class="page-head">
    <div>
        <p class="ws-eyebrow">Ringkasan Operasional Hari Ini &middot; {{ now()->translatedFormat('d F Y') }}</p>
        <h1 class="ws-display-title">Dashboard Laporan Owner</h1>
        <p class="page-head__sub">Pantau omzet terverifikasi, metode pembayaran, jam ramai, dan stok bahan menipis secara langsung.</p>
    </div>
    <div class="page-head__actions">
        <a href="{{ route('laporan.index') }}" class="btn btn--primary">Laporan Lengkap &amp; Ekspor</a>
        <a href="{{ route('owner.menu.create') }}" class="btn btn--outline">+ Tambah Menu</a>
    </div>
</div>

{{-- Metrik Keuangan Hari Ini (Real DB Data) --}}
<section class="metric-grid" aria-label="Ringkasan penjualan hari ini">
    <article class="metric-card metric-card--primary">
        <div class="metric-card__label">Omzet Terverifikasi Hari Ini</div>
        <div class="metric-card__val">Rp {{ number_format((float) ($ringkasanHariIni->omzet ?? 0), 0, ',', '.') }}</div>
        <div class="metric-card__hint">{{ (int) ($ringkasanHariIni->jumlah_pesanan ?? 0) }} pesanan terbayar hari ini</div>
    </article>

    <article class="metric-card">
        <div class="metric-card__label">Pembayaran QRIS Statis</div>
        <div class="metric-card__val">Rp {{ number_format((float) ($ringkasanHariIni->total_qris ?? 0), 0, ',', '.') }}</div>
        <div class="metric-card__hint">Terverifikasi kasir hari ini</div>
    </article>

    <article class="metric-card">
        <div class="metric-card__label">Pembayaran Tunai (Cash)</div>
        <div class="metric-card__val">Rp {{ number_format((float) ($ringkasanHariIni->total_tunai ?? 0), 0, ',', '.') }}</div>
        <div class="metric-card__hint">Terverifikasi kasir hari ini</div>
    </article>

    <article class="metric-card">
        <div class="metric-card__label">Aset Operasional</div>
        <div class="metric-card__val">{{ $totalMenu }} Menu</div>
        <div class="metric-card__hint">{{ $totalMeja }} meja QR &middot; {{ $totalStaf }} staf &middot; {{ $totalCabang }} cabang</div>
    </article>
</section>

{{-- Grafik Penjualan Per Jam & Menu Terlaris --}}
<section class="panel-grid-2" aria-label="Statistik jam ramai dan menu terlaris">
    <article class="ws-card">
        <div class="ws-card__head">
            <div>
                <p class="ws-eyebrow">Distribusi Waktu Order Hari Ini</p>
                <h2 class="ws-card__title">Berapa pesanan masuk per jam hari ini?</h2>
            </div>
            <a href="{{ route('laporan.index') }}" class="btn btn--ghost btn--sm">Filter Periode</a>
        </div>

        @if ($penjualanPerJam->isEmpty())
            <div class="empty-state" style="padding: var(--sp-5);">
                <p class="empty-state__title">Belum Ada Transaksi Hari Ini</p>
                <p class="empty-state__text" style="margin-bottom: 0;">Grafik jam ramai akan terisi otomatis setelah pesanan pelanggan masuk hari ini.</p>
            </div>
        @else
            <div class="bar-chart" role="list" aria-label="Grafik batang pesanan per jam">
                @foreach ($penjualanPerJam as $row)
                    @php $pct = round(((int) $row->jumlah_pesanan / $maxJam) * 100); @endphp
                    <div role="listitem">
                        <div class="bar-row__head">
                            <span class="bar-row__name ws-mono">{{ str_pad((string) $row->jam, 2, '0', STR_PAD_LEFT) }}:00</span>
                            <span class="bar-row__val">{{ $row->jumlah_pesanan }} pesanan &middot; Rp {{ number_format((float) $row->total_nilai, 0, ',', '.') }}</span>
                        </div>
                        <div class="bar-row__track">
                            <div class="bar-row__fill" style="width: {{ max(4, $pct) }}%;"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </article>

    <article class="ws-card">
        <div class="ws-card__head">
            <div>
                <p class="ws-eyebrow">Performa Produk</p>
                <h2 class="ws-card__title">Menu apa yang paling banyak dipesan?</h2>
            </div>
            <a href="{{ route('owner.menu.index') }}" class="btn btn--ghost btn--sm">Kelola Menu</a>
        </div>

        @if ($menuTerlaris->isEmpty())
            <div class="empty-state" style="padding: var(--sp-5);">
                <p class="empty-state__title">Belum Ada Data Penjualan Menu</p>
                <p class="empty-state__text" style="margin-bottom: 0;">Menu terlaris akan muncul setelah pesanan pelanggan terverifikasi lunas.</p>
            </div>
        @else
            <div class="bar-chart" role="list" aria-label="Grafik batang menu terlaris">
                @foreach ($menuTerlaris as $row)
                    @php $pct = round(((int) $row->total_terjual / $maxMenu) * 100); @endphp
                    <div role="listitem">
                        <div class="bar-row__head">
                            <span class="bar-row__name">{{ $row->nama_menu }}</span>
                            <span class="bar-row__val">{{ $row->total_terjual }} porsi &middot; Rp {{ number_format((float) $row->total_pendapatan, 0, ',', '.') }}</span>
                        </div>
                        <div class="bar-row__track">
                            <div class="bar-row__fill bar-row__fill--espresso" style="width: {{ max(4, $pct) }}%;"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </article>
</section>

{{-- Pesanan Terbaru & Peringatan Stok Menipis --}}
<section class="panel-grid-2" style="grid-template-columns: minmax(0, 1.5fr) minmax(280px, 1fr);">
    <article class="ws-card">
        <div class="ws-card__head">
            <div>
                <p class="ws-eyebrow">Aktivitas Transaksi Terkini</p>
                <h2 class="ws-card__title">Rincian Pesanan Terbaru</h2>
            </div>
            <a href="{{ route('laporan.index') }}" class="btn btn--ghost btn--sm">Semua Laporan</a>
        </div>

        <div class="table-wrap" style="border: none;">
            <table class="ws-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Meja</th>
                        <th>Jam</th>
                        <th>Metode</th>
                        <th>Total</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pesananTerbaru as $ord)
                        @php [$stText, $stClass] = $statusLabel[$ord->status] ?? [$ord->status, 'badge--neutral']; @endphp
                        <tr>
                            <td>
                                <strong class="ws-mono">{{ $ord->no_antrean }}</strong><br>
                                <span class="ws-mono" style="font-size: 0.72rem; color: var(--color-smoke);">{{ $ord->no_pesanan }}</span>
                            </td>
                            <td>{{ $ord->nomor_meja ? 'Meja ' . $ord->nomor_meja : 'Takeaway' }}</td>
                            <td class="num">{{ \Carbon\Carbon::parse($ord->waktu_pesan)->format('H:i') }}</td>
                            <td>{{ $ord->metode_bayar === 'qris_statis' ? 'QRIS' : ($ord->metode_bayar === 'tunai' ? 'Tunai' : '-') }}</td>
                            <td class="num">Rp {{ number_format((float) $ord->total_tagihan, 0, ',', '.') }}</td>
                            <td><span class="badge {{ $stClass }}">{{ $stText }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="empty-state">Belum ada pesanan tercatat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </article>

    <article class="ws-card">
        <div class="ws-card__head">
            <div>
                <p class="ws-eyebrow">Peringatan Inventori</p>
                <h2 class="ws-card__title">Stok Menipis / Habis</h2>
            </div>
            <a href="{{ route('stok.bahan-baku.monitoring') }}" class="btn btn--ghost btn--sm">Monitoring</a>
        </div>

        @if ($stokMenipis->isEmpty())
            <div class="empty-state" style="padding: var(--sp-5);">
                <p class="empty-state__title">Semua Stok Aman</p>
                <p class="empty-state__text" style="margin-bottom: 0;">Tidak ada bahan baku di bawah batas minimum saat ini.</p>
            </div>
        @else
            <div style="display: flex; flex-direction: column; gap: 10px;">
                @foreach ($stokMenipis as $item)
                    <div style="padding: 12px 14px; border-radius: var(--radius-input); background: {{ (float) $item->stok == 0 ? 'var(--status-err-bg)' : 'var(--status-warn-bg)' }}; border: 1px solid {{ (float) $item->stok == 0 ? 'var(--status-err-border)' : 'var(--status-warn-border)' }}; display: flex; justify-content: space-between; align-items: center; gap: 10px;">
                        <div>
                            <strong>{{ $item->nama_bahan }}</strong>
                            <div style="font-size: 0.78rem; color: var(--color-smoke);">{{ $item->nama_cabang }}</div>
                        </div>
                        <div style="text-align: right;">
                            <div class="ws-mono" style="font-weight: 600;">{{ number_format((float) $item->stok, 2, ',', '.') }} {{ $item->satuan }}</div>
                            <div style="font-size: 0.72rem; color: var(--color-smoke);">Min: {{ number_format((float) $item->batas_minimum, 2, ',', '.') }}</div>
                        </div>
                    </div>
                @endforeach
                <a href="{{ route('stok.mutasi.create') }}" class="btn btn--outline btn--sm btn--full" style="margin-top: 6px;">
                    Catat Penambahan Stok
                </a>
            </div>
        @endif
    </article>
</section>
@endsection
