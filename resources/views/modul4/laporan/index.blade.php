@extends('modul4.layout')

@section('title', 'Laporan Penjualan')

@section('content')
@php
    $maxJam = max(1, (int) ($jamRamai->max('jumlah_pesanan') ?? 1));
    $maxMenu = max(1, (int) ($menuTerlaris->max('total_terjual') ?? 1));
@endphp

<div class="page-head">
    <div>
        <p class="ws-eyebrow">Analitik &amp; Keuangan &middot; {{ $from }} s/d {{ $to }}</p>
        <h1 class="ws-display-title">Laporan Penjualan</h1>
    </div>
    <div class="page-head__actions">
        <a href="{{ route('laporan.export.pdf', request()->query()) }}" class="btn btn--outline">Ekspor PDF</a>
        <a href="{{ route('laporan.export.xlsx', request()->query()) }}" class="btn btn--primary">Ekspor XLSX</a>
    </div>
</div>

<form method="GET" action="{{ route('laporan.index') }}" class="filter-bar" aria-label="Filter periode laporan">
    <div class="form-group">
        <label for="periode" class="form-label">Periode</label>
        <select id="periode" name="periode" class="form-select">
            <option value="hari_ini" @selected($periode === 'hari_ini')>Hari ini</option>
            <option value="tujuh_hari" @selected($periode === 'tujuh_hari')>7 hari terakhir</option>
            <option value="bulan_ini" @selected($periode === 'bulan_ini')>Bulan ini</option>
            <option value="rentang" @selected($periode === 'rentang')>Rentang tanggal</option>
        </select>
    </div>
    <div class="form-group">
        <label for="dari" class="form-label">Dari Tanggal</label>
        <input id="dari" name="dari" type="date" class="form-input ws-mono" value="{{ request('dari', $from) }}">
    </div>
    <div class="form-group">
        <label for="sampai" class="form-label">Sampai Tanggal</label>
        <input id="sampai" name="sampai" type="date" class="form-input ws-mono" value="{{ request('sampai', $to) }}">
    </div>
    <div class="form-group">
        <label for="cabang_id" class="form-label">Cabang</label>
        <select id="cabang_id" name="cabang_id" class="form-select">
            <option value="">Semua cabang</option>
            @foreach ($cabangs as $cabang)
                <option value="{{ $cabang->id }}" @selected(request('cabang_id') == $cabang->id)>{{ $cabang->nama_cabang }}</option>
            @endforeach
        </select>
    </div>
    <button type="submit" class="btn btn--espresso">Tampilkan</button>
</form>

<section class="metric-grid" aria-label="Ringkasan periode">
    <article class="metric-card metric-card--primary">
        <div class="metric-card__label">Omzet Terverifikasi</div>
        <div class="metric-card__val">Rp {{ number_format((float) $payments->omzet, 0, ',', '.') }}</div>
        <div class="metric-card__hint">{{ $payments->jumlah_pembayaran }} pembayaran sah</div>
    </article>
    <article class="metric-card">
        <div class="metric-card__label">Jumlah Pesanan</div>
        <div class="metric-card__val">{{ $payments->jumlah_pesanan }}</div>
        <div class="metric-card__hint">Pesanan terverifikasi pada periode ini</div>
    </article>
    <article class="metric-card">
        <div class="metric-card__label">Pembayaran QRIS Statis</div>
        <div class="metric-card__val">Rp {{ number_format((float) $payments->total_qris, 0, ',', '.') }}</div>
        <div class="metric-card__hint">Non-tunai tervalidasi</div>
    </article>
    <article class="metric-card">
        <div class="metric-card__label">Pembayaran Tunai (Cash)</div>
        <div class="metric-card__val">Rp {{ number_format((float) $payments->total_tunai, 0, ',', '.') }}</div>
        <div class="metric-card__hint">Kas tunai tervalidasi</div>
    </article>
</section>

<section class="panel-grid-2">
    <article class="ws-card">
        <div class="ws-card__head">
            <h2 class="ws-card__title">Statistik Penjualan per Jam</h2>
        </div>
        @if ($jamRamai->isEmpty())
            <p style="margin: 0; color: var(--color-smoke); font-size: 0.88rem;">Belum ada data jam ramai pada periode ini.</p>
        @else
            <div class="bar-chart" style="margin-bottom: var(--sp-4);">
                @foreach ($jamRamai as $row)
                    @php $pct = round(((int) $row->jumlah_pesanan / $maxJam) * 100); @endphp
                    <div>
                        <div class="bar-row__head">
                            <span class="bar-row__name ws-mono">{{ str_pad((string) $row->jam, 2, '0', STR_PAD_LEFT) }}:00</span>
                            <span class="bar-row__val">{{ $row->jumlah_pesanan }} pesanan &middot; Rp {{ number_format((float) $row->total_nilai_pesanan, 0, ',', '.') }}</span>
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
            <h2 class="ws-card__title">Menu Terlaris</h2>
        </div>
        @if ($menuTerlaris->isEmpty())
            <p style="margin: 0; color: var(--color-smoke); font-size: 0.88rem;">Belum ada data menu terlaris pada periode ini.</p>
        @else
            <div class="bar-chart">
                @foreach ($menuTerlaris as $row)
                    @php $pct = round(((int) $row->total_terjual / $maxMenu) * 100); @endphp
                    <div>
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

<section class="ws-card" style="margin-bottom: var(--sp-5);">
    <div class="ws-card__head">
        <h2 class="ws-card__title">Daftar Transaksi Terverifikasi</h2>
    </div>
    <div class="table-wrap" style="border: none;">
        <table class="ws-table">
            <thead>
                <tr>
                    <th>Kode Pesanan</th>
                    <th>Waktu Bayar</th>
                    <th>Metode</th>
                    <th>Nominal</th>
                    <th>Kasir</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($transaksi as $row)
                    <tr>
                        <td class="ws-mono"><strong>{{ $row->no_pesanan }}</strong></td>
                        <td class="num">{{ $row->waktu_bayar }}</td>
                        <td>
                            <span class="badge {{ $row->metode === 'tunai' ? 'badge--neutral' : 'badge--corten' }}">
                                {{ $row->metode === 'tunai' ? 'Tunai' : 'QRIS Statis' }}
                            </span>
                        </td>
                        <td class="num">Rp {{ number_format((float) $row->nominal_tagihan, 0, ',', '.') }}</td>
                        <td>{{ $row->kasir }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty-state">Tidak ada transaksi pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<section class="panel-grid-2">
    <article class="ws-card">
        <div class="ws-card__head">
            <h2 class="ws-card__title">Rekap Harian</h2>
        </div>
        <div class="table-wrap" style="border: none;">
            <table class="ws-table">
                <thead><tr><th>Tanggal</th><th>Cabang</th><th>Trx</th><th>Tunai</th><th>QRIS</th><th>Omzet</th></tr></thead>
                <tbody>
                    @forelse ($laporanHarian as $row)
                        <tr>
                            <td class="num">{{ $row->tanggal }}</td>
                            <td>{{ $row->nama_cabang }}</td>
                            <td class="num">{{ $row->total_transaksi }}</td>
                            <td class="num">Rp {{ number_format((float) $row->total_tunai, 0, ',', '.') }}</td>
                            <td class="num">Rp {{ number_format((float) $row->total_qris, 0, ',', '.') }}</td>
                            <td class="num"><strong>Rp {{ number_format((float) $row->total_omzet, 0, ',', '.') }}</strong></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty-state">Tidak ada data harian.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </article>

    <article class="ws-card">
        <div class="ws-card__head">
            <h2 class="ws-card__title">Rekap Bulanan &amp; Stok Menipis</h2>
        </div>
        <div class="table-wrap" style="border: none; margin-bottom: var(--sp-4);">
            <table class="ws-table">
                <thead><tr><th>Periode</th><th>Cabang</th><th>Trx</th><th>Omzet</th></tr></thead>
                <tbody>
                    @forelse ($laporanBulanan as $row)
                        <tr>
                            <td class="num">{{ $row->tahun }}-{{ str_pad((string) $row->bulan, 2, '0', STR_PAD_LEFT) }}</td>
                            <td>{{ $row->nama_cabang }}</td>
                            <td class="num">{{ $row->total_transaksi }}</td>
                            <td class="num"><strong>Rp {{ number_format((float) $row->total_omzet, 0, ',', '.') }}</strong></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty-state">Tidak ada data bulanan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <h3 style="font-size: 0.92rem; margin: 0 0 8px;">Stok Menipis Saat Ini ({{ $stokMenipis->count() }})</h3>
        <div class="table-wrap" style="border: none;">
            <table class="ws-table">
                <thead><tr><th>Bahan</th><th>Stok</th><th>Minimum</th></tr></thead>
                <tbody>
                    @forelse ($stokMenipis as $row)
                        <tr>
                            <td>{{ $row->nama_bahan }}</td>
                            <td class="num">{{ $row->stok }}</td>
                            <td class="num">{{ $row->batas_minimum }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="empty-state">Tidak ada stok menipis.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </article>
</section>
@endsection
