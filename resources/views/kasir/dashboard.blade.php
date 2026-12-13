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
    $promoAktifList = $promoAktifList ?? collect();
@endphp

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
        Semua Pesanan Hari Ini
        <span class="pos-tab__count">{{ $semuaPesananHariIni->count() }}</span>
    </button>
    <button type="button" class="pos-tab" role="tab" id="tab-walkin" aria-controls="panel-walkin" aria-selected="{{ $cartCount > 0 ? 'true' : 'false' }}">
        Order Walk-in Kasir
        <span class="pos-tab__count">{{ $cartCount }}</span>
    </button>
    <button type="button" class="pos-tab" role="tab" id="tab-riwayat" aria-controls="panel-riwayat" aria-selected="false">
        Riwayat Transaksi
        <span class="pos-tab__count">{{ $riwayatLunasHariIni->count() }}</span>
    </button>
</div>

{{-- PANEL 1: Antrean Pembayaran Masuk --}}
<section id="panel-antrean" role="tabpanel" aria-labelledby="tab-antrean" @if($cartCount > 0) hidden @endif>
    @if ($tagihanMenunggu->isEmpty())
        <div class="ws-card empty-state">
            <h2 class="empty-state__title">Tidak Ada Tagihan Menunggu</h2>
            <p class="empty-state__text">Semua pesanan QR meja dan kasir sudah diverifikasi. Pesanan baru akan tampil di sini saat pelanggan checkout.</p>
            <button type="button" class="btn btn--outline" onclick="switchPosTab('tab-walkin')">Buat Pesanan Walk-in</button>
        </div>
    @else
        <div class="queue-grid">
            @foreach ($tagihanMenunggu as $tagihan)
                <article class="queue-card">
                    <div class="queue-card__top">
                        <div>
                            <div class="queue-card__num">{{ $tagihan->no_antrean }}</div>
                            <div class="queue-card__code">{{ $tagihan->no_pesanan }}</div>
                        </div>
                        <span class="badge {{ $tagihan->asal_pesanan === 'qr_meja' ? 'badge--corten' : 'badge--neutral' }}">
                            {{ $tagihan->asal_pesanan === 'qr_meja' ? 'QR Meja' : 'Walk-in' }}
                        </span>
                    </div>

                    <div>
                        <div class="queue-card__customer">{{ $tagihan->nama_pelanggan }}</div>
                        <div class="queue-card__meta">
                            {{ $tagihan->nomor_meja ? 'Meja ' . $tagihan->nomor_meja . ' (' . ucfirst($tagihan->area_meja) . ')' : 'Takeaway / Tanpa Meja' }}
                            &middot; {{ $tagihan->total_porsi }} porsi
                        </div>
                        <div class="queue-card__meta ws-mono">Masuk: {{ \Carbon\Carbon::parse($tagihan->waktu_pesan)->format('H:i') }}</div>
                    </div>

                    <div class="queue-card__foot">
                        <span class="queue-card__total">Rp {{ number_format($tagihan->total_tagihan, 0, ',', '.') }}</span>
                        <a href="{{ route('kasir.pesanan.bayar', $tagihan->pesanan_id) }}" class="btn btn--primary btn--sm">
                            Verifikasi Bayar
                        </a>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</section>

{{-- PANEL 2: Semua Pesanan Hari Ini (Semua Status) --}}
<section id="panel-semua" role="tabpanel" aria-labelledby="tab-semua" hidden>
    <div class="status-filter-row" role="group" aria-label="Filter status pesanan">
        <button type="button" class="btn btn--espresso btn--sm status-filter-btn" data-status="all" aria-pressed="true">Semua ({{ $semuaPesananHariIni->count() }})</button>
        <button type="button" class="btn btn--ghost btn--sm status-filter-btn" data-status="menunggu_pembayaran" aria-pressed="false">Menunggu Dibayar</button>
        <button type="button" class="btn btn--ghost btn--sm status-filter-btn" data-status="dibayar" aria-pressed="false">Dibayar</button>
        <button type="button" class="btn btn--ghost btn--sm status-filter-btn" data-status="diproses" aria-pressed="false">Diproses</button>
        <button type="button" class="btn btn--ghost btn--sm status-filter-btn" data-status="siap" aria-pressed="false">Siap</button>
        <button type="button" class="btn btn--ghost btn--sm status-filter-btn" data-status="selesai" aria-pressed="false">Selesai</button>
        <button type="button" class="btn btn--ghost btn--sm status-filter-btn" data-status="dibatalkan" aria-pressed="false">Dibatalkan</button>
    </div>

    <div class="table-wrap">
        <table class="ws-table">
            <thead>
                <tr>
                    <th>Antrean &amp; Kode</th>
                    <th>Pelanggan &amp; Meja</th>
                    <th>Jam</th>
                    <th>Metode</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody id="all-orders-body">
                @forelse ($semuaPesananHariIni as $ord)
                    @php
                        [$stText, $stClass] = $statusLabel[$ord->status] ?? [$ord->status, 'badge--neutral'];
                    @endphp
                    <tr data-order-status="{{ $ord->status }}">
                        <td>
                            <strong class="ws-mono">{{ $ord->no_antrean }}</strong><br>
                            <span class="ws-mono" style="font-size: 0.76rem; color: var(--color-smoke);">{{ $ord->no_pesanan }}</span>
                        </td>
                        <td>
                            <strong>{{ $ord->nama_pelanggan }}</strong><br>
                            <span style="font-size: 0.78rem; color: var(--color-smoke);">
                                {{ $ord->nomor_meja ? 'Meja ' . $ord->nomor_meja : 'Takeaway' }}
                            </span>
                        </td>
                        <td class="num">{{ \Carbon\Carbon::parse($ord->waktu_pesan)->format('H:i') }}</td>
                        <td>
                            @if ($ord->metode_bayar === 'tunai')
                                Tunai
                            @elseif ($ord->metode_bayar === 'qris_statis')
                                QRIS Statis
                            @else
                                <span style="color: var(--color-smoke);">Belum dibayar</span>
                            @endif
                        </td>
                        <td class="num">Rp {{ number_format($ord->total_tagihan, 0, ',', '.') }}</td>
                        <td><span class="badge {{ $stClass }}">{{ $stText }}</span></td>
                        <td>
                            @if ($ord->status === 'menunggu_pembayaran')
                                <a href="{{ route('kasir.pesanan.bayar', $ord->pesanan_id) }}" class="btn btn--primary btn--sm">Bayar</a>
                            @elseif ($ord->status !== 'dibatalkan')
                                <a href="{{ route('kasir.pesanan.struk', $ord->pesanan_id) }}" class="btn btn--outline btn--sm">Struk</a>
                            @else
                                <span style="font-size: 0.78rem; color: var(--color-smoke);">{{ $ord->catatan ?: 'Batal' }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="empty-state">Belum ada pesanan masuk hari ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

{{-- PANEL 3: Buat Pesanan Walk-in Kasir --}}
<section id="panel-walkin" role="tabpanel" aria-labelledby="tab-walkin" @if($cartCount === 0) hidden @endif>
    @if ($promoAktifList->isNotEmpty())
        <div class="ws-card" style="padding: 12px 16px; margin-bottom: var(--sp-4); background: var(--color-sandstone-tint); border-left: 4px solid var(--color-corten);">
            <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 8px; font-size: 0.86rem;">
                <span class="badge badge--corten">Promo Aktif</span>
                @foreach ($promoAktifList as $promo)
                    <span style="background: #fff; border: 1px solid var(--color-driftwood); padding: 3px 10px; border-radius: 999px; font-size: 0.8rem;">
                        <strong>{{ $promo->nama_promo }}</strong>
                        ({{ $promo->tipe_diskon === 'persen' ? rtrim(rtrim(number_format($promo->nilai_diskon, 2, '.', ''), '0'), '.') . '%' : 'Rp ' . number_format($promo->nilai_diskon, 0, ',', '.') }})
                        @if ($promo->jenis_promo === 'pelajar' && $promo->jam_mulai && $promo->jam_selesai)
                            &middot; <span class="ws-mono">{{ substr($promo->jam_mulai, 0, 5) }}–{{ substr($promo->jam_selesai, 0, 5) }}</span>
                        @endif
                    </span>
                @endforeach
                <span style="color: var(--color-smoke); font-size: 0.8rem; margin-left: auto;">Terapkan promo saat verifikasi pembayaran.</span>
            </div>
        </div>
    @endif

    <div class="pos-split">
        <div>
            @foreach ($kategoriList as $kategori)
                @if ($kategori->menu->isNotEmpty())
                    <div style="margin-bottom: var(--sp-6);">
                        <h2 style="font-family: var(--font-display); font-size: 1.35rem; color: var(--color-corten); margin: 0 0 var(--sp-3); display: flex; align-items: center; gap: 8px;">
                            <span>{{ $kategori->nama_kategori }}</span>
                            @if (strtolower($kategori->nama_kategori) === 'paket')
                                <span class="badge badge--corten" style="font-size: 0.72rem;">Paket Bundling</span>
                            @endif
                        </h2>
                        <div class="pos-menu-grid">
                            @foreach ($kategori->menu as $menu)
                                <article @class(['pos-menu-item', 'pos-menu-item--soldout' => ! $menu->tersedia])>
                                    <div style="display: flex; justify-content: space-between; gap: 8px; align-items: flex-start;">
                                        <strong style="font-size: 0.94rem;">{{ $menu->nama_menu }}</strong>
                                        @if (! $menu->tersedia)
                                            <span class="badge badge--err">Habis</span>
                                        @endif
                                    </div>
                                    <div class="ws-mono" style="font-weight: 600; color: var(--color-corten-deep); font-size: 0.9rem;">
                                        Rp {{ number_format($menu->harga, 0, ',', '.') }}
                                    </div>

                                    @if ($menu->tersedia)
                                        <form method="POST" action="{{ route('kasir.pos.cart.add') }}" style="margin-top: auto; display: flex; flex-direction: column; gap: 8px;">
                                            @csrf
                                            <input type="hidden" name="menu_id" value="{{ $menu->id }}">
                                            <div style="display: flex; gap: 6px;">
                                                <label for="pos-qty-{{ $menu->id }}" class="sr-only">Jumlah</label>
                                                <input type="number" id="pos-qty-{{ $menu->id }}" name="jumlah" class="form-input ws-mono" style="width: 64px; min-height: 38px; padding: 6px;" value="1" min="1" max="50" required>
                                                <label for="pos-note-{{ $menu->id }}" class="sr-only">Catatan</label>
                                                <input type="text" id="pos-note-{{ $menu->id }}" name="catatan_item" class="form-input" style="flex: 1; min-height: 38px; padding: 6px 10px; font-size: 0.82rem;" placeholder="Catatan" maxlength="150">
                                            </div>
                                            <button type="submit" class="btn btn--outline btn--sm btn--full">+ Tambah</button>
                                        </form>
                                    @else
                                        <button type="button" class="btn btn--ghost btn--sm btn--full" disabled style="margin-top: auto;">Habis</button>
                                    @endif
                                </article>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endforeach
        </div>

        <aside class="ws-card pos-checkout-sticky" aria-label="Keranjang walk-in kasir">
            <div class="ws-card__head">
                <h2 class="ws-card__title">Keranjang Walk-in</h2>
                <span class="badge badge--corten ws-mono">{{ $cartCount }} item</span>
            </div>

            @if (empty($cart))
                <p style="margin: 0; font-size: 0.88rem; color: var(--color-smoke);">
                    Tambahkan menu di sebelah kiri untuk membuat pesanan langsung di kasir.
                </p>
            @else
                <div style="display: flex; flex-direction: column; gap: 10px; margin-bottom: var(--sp-4);">
                    @foreach ($cart as $item)
                        <div style="padding-bottom: 10px; border-bottom: 1px solid var(--color-driftwood);">
                            <div style="display: flex; justify-content: space-between; gap: 8px; margin-bottom: 6px;">
                                <strong style="font-size: 0.9rem;">{{ $item['nama_menu'] }}</strong>
                                <span class="ws-mono" style="font-weight: 600; color: var(--color-corten-deep);">Rp {{ number_format($item['harga'] * $item['jumlah'], 0, ',', '.') }}</span>
                            </div>
                            <form method="POST" action="{{ route('kasir.pos.cart.update') }}" style="display: flex; gap: 6px; align-items: center;">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="menu_id" value="{{ $item['menu_id'] }}">
                                <input type="number" name="jumlah" class="form-input ws-mono" style="width: 64px; min-height: 36px; padding: 4px 6px;" value="{{ $item['jumlah'] }}" min="0" max="50" required aria-label="Jumlah {{ $item['nama_menu'] }}">
                                <input type="text" name="catatan_item" class="form-input" style="flex: 1; min-height: 36px; padding: 4px 8px; font-size: 0.8rem;" value="{{ $item['catatan_item'] }}" placeholder="Catatan" maxlength="150" aria-label="Catatan {{ $item['nama_menu'] }}">
                                <button type="submit" class="btn btn--ghost btn--sm">Ubah</button>
                            </form>
                            <form method="POST" action="{{ route('kasir.pos.cart.remove', $item['menu_id']) }}" style="margin-top: 6px; text-align: right;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn--danger btn--sm" style="min-height: 28px; padding: 2px 10px;">Hapus</button>
                            </form>
                        </div>
                    @endforeach
                </div>

                <div style="display: flex; justify-content: space-between; align-items: baseline; padding: 12px 14px; border-radius: var(--radius-input); background: var(--color-sandstone-tint); margin-bottom: var(--sp-4);">
                    <strong>Total Tagihan</strong>
                    <span class="ws-mono" style="font-size: 1.2rem; font-weight: 600; color: var(--color-corten-deep);">Rp {{ number_format($totalCart, 0, ',', '.') }}</span>
                </div>

                <form method="POST" action="{{ route('kasir.pos.order.store') }}">
                    @csrf
                    <div class="form-group">
                        <label for="nama_pelanggan" class="form-label">Nama Pelanggan <span class="req">*</span></label>
                        <input type="text" id="nama_pelanggan" name="nama_pelanggan" class="form-input" value="{{ old('nama_pelanggan') }}" placeholder="Nama pelanggan" required>
                    </div>
                    <div class="form-group">
                        <label for="meja_id" class="form-label">Nomor Meja (Opsional)</label>
                        <select id="meja_id" name="meja_id" class="form-select">
                            <option value="">Takeaway / Tanpa Meja</option>
                            @foreach ($mejaList as $meja)
                                <option value="{{ $meja->id }}" @selected(old('meja_id') == $meja->id)>
                                    Meja {{ $meja->nomor_meja }} ({{ ucfirst($meja->area) }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="catatan" class="form-label">Catatan Pesanan</label>
                        <textarea id="catatan" name="catatan" class="form-textarea" rows="2" placeholder="Opsional">{{ old('catatan') }}</textarea>
                    </div>
                    <button type="submit" class="btn btn--primary btn--full">Simpan &amp; Lanjut Verifikasi Bayar</button>
                </form>
            @endif
        </aside>
    </div>
</section>

{{-- PANEL 4: Riwayat Transaksi Lunas Hari Ini --}}
<section id="panel-riwayat" role="tabpanel" aria-labelledby="tab-riwayat" hidden>
    <div class="table-wrap">
        <table class="ws-table">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Kode Pesanan</th>
                    <th>Pelanggan</th>
                    <th>Metode</th>
                    <th>Total</th>
                    <th>Kasir</th>
                    <th>Bukti / Ref</th>
                    <th>Struk</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($riwayatLunasHariIni as $bayar)
                    @php
                        $tagihanVal = $bayar->nominal_tagihan ?? $bayar->jumlah_tagihan ?? 0;
                        $refVal = $bayar->no_referensi ?? $bayar->referensi_pembayaran;
                    @endphp
                    <tr>
                        <td class="num">{{ $bayar->waktu_bayar?->format('H:i') ?? $bayar->waktu_bayar }}</td>
                        <td>
                            <strong class="ws-mono">{{ $bayar->pesanan->no_antrean }}</strong><br>
                            <span class="ws-mono" style="font-size: 0.76rem; color: var(--color-smoke);">{{ $bayar->pesanan->no_pesanan }}</span>
                        </td>
                        <td>{{ $bayar->pesanan->nama_pelanggan }}</td>
                        <td>
                            <span class="badge {{ $bayar->metode === 'tunai' ? 'badge--neutral' : 'badge--corten' }}">
                                {{ $bayar->metode === 'tunai' ? 'Tunai' : 'QRIS (' . ($bayar->akunPembayaran->nama_merchant ?? 'Statis') . ')' }}
                            </span>
                        </td>
                        <td class="num">Rp {{ number_format((float) $tagihanVal, 0, ',', '.') }}</td>
                        <td>{{ $bayar->kasir->nama ?? '-' }}</td>
                        <td class="ws-mono" style="font-size: 0.78rem;">{{ $refVal ?: 'Terverifikasi Kasir' }}</td>
                        <td>
                            <a href="{{ route('kasir.pesanan.struk', $bayar->pesanan_id) }}" class="btn btn--outline btn--sm">Lihat Struk</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="empty-state">Belum ada transaksi terverifikasi hari ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection

@push('scripts')
<script>
    const posTabs = document.querySelectorAll('.pos-tab');
    const posPanels = document.querySelectorAll('[role="tabpanel"]');

    function switchPosTab(tabId) {
        posTabs.forEach((tab) => {
            const active = tab.id === tabId;
            tab.setAttribute('aria-selected', String(active));
        });
        posPanels.forEach((panel) => {
            panel.hidden = panel.getAttribute('aria-labelledby') !== tabId;
        });
    }

    posTabs.forEach((tab) => {
        tab.addEventListener('click', () => switchPosTab(tab.id));
    });

    // Filter status di tab Semua Pesanan
    const filterBtns = document.querySelectorAll('.status-filter-btn');
    const orderRows = document.querySelectorAll('#all-orders-body tr[data-order-status]');
    filterBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            const st = btn.dataset.status;
            filterBtns.forEach((b) => {
                const on = b === btn;
                b.setAttribute('aria-pressed', String(on));
                b.className = on ? 'btn btn--espresso btn--sm status-filter-btn' : 'btn btn--ghost btn--sm status-filter-btn';
            });
            orderRows.forEach((row) => {
                row.hidden = st !== 'all' && row.dataset.orderStatus !== st;
            });
        });
    });
</script>
@endpush