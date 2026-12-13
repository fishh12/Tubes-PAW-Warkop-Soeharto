@extends('modul4.layout')

@section('title', 'Laporan & Analisis Bisnis')

@section('content')
@php
    $maxJam = max(1, (int) ($jamRamai->max('jumlah_pesanan') ?? 1));
    $maxMenu = max(1, (int) ($menuTerlaris->max('total_terjual') ?? 1));
    $maxKategori = max(1.0, (float) ($performaKategori->max('total_pendapatan') ?? 1));
@endphp

<div class="page-head">
    <div>
        <p class="ws-eyebrow">Analitik, Keuangan &amp; Insight Bisnis &middot; {{ $from }} s/d {{ $to }}</p>
        <h1 class="ws-display-title">Laporan &amp; Analisis Penjualan</h1>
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

{{-- KPI Utama + Pertumbuhan Periode Sebelumnya --}}
<section class="metric-grid" aria-label="Ringkasan periode">
    <article class="metric-card metric-card--primary">
        <div class="metric-card__label">Omzet Bersih Terverifikasi</div>
        <div class="metric-card__val">Rp {{ number_format((float) $payments->omzet, 0, ',', '.') }}</div>
        <div class="metric-card__hint">
            @if ($pertumbuhanOmzetPct !== null)
                {{ $pertumbuhanOmzetPct >= 0 ? '+' : '' }}{{ $pertumbuhanOmzetPct }}% vs {{ $prevFrom }} s/d {{ $prevTo }}
            @else
                {{ $payments->jumlah_pembayaran }} pembayaran sah
            @endif
        </div>
    </article>
    <article class="metric-card">
        <div class="metric-card__label">Jumlah Pesanan &amp; AOV</div>
        <div class="metric-card__val">{{ $payments->jumlah_pesanan }} <span style="font-size: 0.9rem; font-weight: 500;">trx</span></div>
        <div class="metric-card__hint">
            Rata-rata: <strong class="ws-mono">Rp {{ number_format($aov, 0, ',', '.') }}</strong>/pesanan
        </div>
    </article>
    <article class="metric-card">
        <div class="metric-card__label">Komposisi Pembayaran</div>
        <div class="metric-card__val" style="font-size: 1.05rem;">
            QRIS: Rp {{ number_format((float) $payments->total_qris, 0, ',', '.') }}
        </div>
        <div class="metric-card__hint">
            Tunai: <strong class="ws-mono">Rp {{ number_format((float) $payments->total_tunai, 0, ',', '.') }}</strong>
        </div>
    </article>
    <article class="metric-card">
        <div class="metric-card__label">Total Diskon Promo</div>
        <div class="metric-card__val" style="color: var(--color-corten-deep);">
            Rp {{ number_format((float) ($payments->total_diskon ?? 0), 0, ',', '.') }}
        </div>
        <div class="metric-card__hint">{{ $payments->pesanan_promo ?? 0 }} transaksi menggunakan promo</div>
    </article>
</section>

{{-- Rekomendasi Bisnis Otomatis (Insight Owner) --}}
@if (! empty($insights))
    <section class="ws-card" style="margin-bottom: var(--sp-5); background: var(--color-sandstone-tint); border-left: 4px solid var(--color-corten);" aria-label="Insight bisnis otomatis">
        <div class="ws-card__head">
            <h2 class="ws-card__title">Insight &amp; Rekomendasi Operasional</h2>
            <span class="badge badge--corten">Analisis Otomatis</span>
        </div>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 12px;">
            @foreach ($insights as $ins)
                @php
                    $badgeCls = $ins['tipe'] === 'ok' ? 'badge--ok' : ($ins['tipe'] === 'warn' ? 'badge--warn' : 'badge--neutral');
                @endphp
                <div style="background: #ffffff; border: 1px solid var(--color-driftwood); border-radius: 8px; padding: 12px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 6px; margin-bottom: 6px;">
                        <strong style="font-size: 0.9rem;">{{ $ins['judul'] }}</strong>
                        <span class="badge {{ $badgeCls }}">{{ strtoupper($ins['tipe']) }}</span>
                    </div>
                    <p style="margin: 0; font-size: 0.83rem; color: var(--color-smoke); line-height: 1.45;">
                        {{ $ins['pesan'] }}
                    </p>
                </div>
            @endforeach
        </div>
    </section>
@endif

{{-- Jam Ramai & Menu Terlaris --}}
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
                            <div class="bar-row__fill" data-bar-width="{{ max(4, $pct) }}"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </article>

    <article class="ws-card">
        <div class="ws-card__head">
            <h2 class="ws-card__title">Menu Terlaris (Top 10)</h2>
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
                            <div class="bar-row__fill bar-row__fill--espresso" data-bar-width="{{ max(4, $pct) }}"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </article>
</section>

{{-- Kontribusi Kategori & Kanal Pemesanan / Cabang --}}
<section class="panel-grid-2">
    <article class="ws-card">
        <div class="ws-card__head">
            <h2 class="ws-card__title">Pendapatan per Kategori Menu</h2>
        </div>
        @if ($performaKategori->isEmpty())
            <p style="margin: 0; color: var(--color-smoke); font-size: 0.88rem;">Belum ada penjualan kategori pada periode ini.</p>
        @else
            <div class="bar-chart">
                @foreach ($performaKategori as $kat)
                    @php $pct = round(((float) $kat->total_pendapatan / $maxKategori) * 100); @endphp
                    <div>
                        <div class="bar-row__head">
                            <span class="bar-row__name">{{ $kat->nama_kategori }} ({{ $kat->total_porsi }} porsi)</span>
                            <span class="bar-row__val">Rp {{ number_format((float) $kat->total_pendapatan, 0, ',', '.') }}</span>
                        </div>
                        <div class="bar-row__track">
                            <div class="bar-row__fill" data-bar-width="{{ max(4, $pct) }}"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </article>

    <article class="ws-card">
        <div class="ws-card__head">
            <h2 class="ws-card__title">Kanal Pemesanan &amp; Performa Cabang</h2>
        </div>
        <div class="table-wrap" style="border: none; margin-bottom: var(--sp-4);">
            <table class="ws-table">
                <thead>
                    <tr>
                        <th>Kanal Order</th>
                        <th>Pesanan</th>
                        <th>Omzet</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($kanalPesanan as $kn)
                        <tr>
                            <td>
                                <span class="badge {{ $kn->asal_pesanan === 'qr_meja' ? 'badge--corten' : 'badge--neutral' }}">
                                    {{ $kn->asal_pesanan === 'qr_meja' ? 'Self-Order QR Meja' : 'Walk-in Kasir' }}
                                </span>
                            </td>
                            <td class="num">{{ $kn->jumlah_pesanan }}</td>
                            <td class="num"><strong>Rp {{ number_format((float) $kn->total_omzet, 0, ',', '.') }}</strong></td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="empty-state">Belum ada data kanal pesanan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <h3 style="font-size: 0.92rem; margin: 0 0 8px;">Rekap per Cabang</h3>
        <div class="table-wrap" style="border: none;">
            <table class="ws-table">
                <thead>
                    <tr>
                        <th>Cabang</th>
                        <th>Transaksi</th>
                        <th>Omzet</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($performaCabang as $cb)
                        <tr>
                            <td><strong>{{ $cb->nama_cabang }}</strong></td>
                            <td class="num">{{ $cb->jumlah_transaksi }}</td>
                            <td class="num"><strong>Rp {{ number_format((float) $cb->total_omzet, 0, ',', '.') }}</strong></td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="empty-state">Tidak ada data cabang.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </article>
</section>

{{-- Evaluasi Promo & Menu Slow-Moving --}}
<section class="panel-grid-2">
    <article class="ws-card">
        <div class="ws-card__head">
            <h2 class="ws-card__title">Efektivitas Promo Terpakai</h2>
        </div>
        <div class="table-wrap" style="border: none;">
            <table class="ws-table">
                <thead>
                    <tr>
                        <th>Nama &amp; Kode Promo</th>
                        <th>Jenis</th>
                        <th>Dipakai</th>
                        <th>Total Diskon</th>
                        <th>Omzet Bersih</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($performaPromo as $pr)
                        <tr>
                            <td>
                                <strong>{{ $pr->nama_promo }}</strong><br>
                                <span class="ws-mono" style="font-size: 0.76rem; color: var(--color-smoke);">{{ $pr->kode_promo }}</span>
                            </td>
                            <td><span class="badge badge--neutral">{{ ucfirst($pr->jenis_promo) }}</span></td>
                            <td class="num">{{ $pr->jumlah_transaksi }}x</td>
                            <td class="num">Rp {{ number_format((float) $pr->total_diskon, 0, ',', '.') }}</td>
                            <td class="num"><strong>Rp {{ number_format((float) $pr->omzet_bersih, 0, ',', '.') }}</strong></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty-state">Belum ada penggunaan promo pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </article>

    <article class="ws-card">
        <div class="ws-card__head">
            <h2 class="ws-card__title">Menu Kurang Laris (Evaluasi Bundling)</h2>
        </div>
        <div class="table-wrap" style="border: none;">
            <table class="ws-table">
                <thead>
                    <tr>
                        <th>Nama Menu</th>
                        <th>Kategori</th>
                        <th>Harga</th>
                        <th>Terjual</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($menuKurangLaris as $kl)
                        <tr>
                            <td><strong>{{ $kl->nama_menu }}</strong></td>
                            <td>{{ $kl->nama_kategori }}</td>
                            <td class="num">Rp {{ number_format((float) $kl->harga, 0, ',', '.') }}</td>
                            <td class="num">
                                <span class="badge {{ (int) $kl->total_terjual === 0 ? 'badge--warn' : 'badge--neutral' }}">
                                    {{ $kl->total_terjual }} porsi
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty-state">Semua menu memiliki performa penjualan baik.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </article>
</section>

{{-- Daftar Transaksi Terverifikasi --}}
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
                    <th>Promo / Diskon</th>
                    <th>Nominal Akhir</th>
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
                        <td>
                            @if ((float) ($row->diskon_nominal ?? 0) > 0)
                                <span class="ws-mono" style="font-size: 0.78rem; color: var(--color-corten-deep);">
                                    {{ $row->kode_promo ?? 'PROMO' }} (-Rp {{ number_format((float) $row->diskon_nominal, 0, ',', '.') }})
                                </span>
                            @else
                                <span style="color: var(--color-smoke);">-</span>
                            @endif
                        </td>
                        <td class="num"><strong>Rp {{ number_format((float) $row->nominal_tagihan, 0, ',', '.') }}</strong></td>
                        <td>{{ $row->kasir }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty-state">Tidak ada transaksi pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

{{-- Rekap Harian, Bulanan & Stok Menipis --}}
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

@push('scripts')
<script>
    document.querySelectorAll('[data-bar-width]').forEach((el) => {
        const w = parseInt(el.dataset.barWidth || '4', 10);
        el.style.width = w + '%';
    });
</script>
@endpush