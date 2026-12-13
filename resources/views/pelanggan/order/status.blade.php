<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Status Pesanan {{ $ringkasan->no_antrean }} | Warkop Soeharto</title>
    @include('partials.design-head')
    <link rel="stylesheet" href="{{ asset('css/pelanggan-app.css') }}">
</head>
<body class="pelanggan-app">
    @php
        $statusMap = [
            'menunggu_pembayaran' => ['label' => 'Menunggu Pembayaran di Kasir', 'step' => 1, 'badge' => 'badge--warn'],
            'dibayar'             => ['label' => 'Pembayaran Terverifikasi, Masuk Antrean Dapur', 'step' => 2, 'badge' => 'badge--corten'],
            'diproses'            => ['label' => 'Pesanan Sedang Disiapkan Dapur', 'step' => 3, 'badge' => 'badge--warn'],
            'siap'                => ['label' => 'Pesanan Siap Diambil di Counter', 'step' => 4, 'badge' => 'badge--ok'],
            'selesai'             => ['label' => 'Pesanan Selesai Diambil', 'step' => 5, 'badge' => 'badge--ok'],
            'dibatalkan'          => ['label' => 'Transaksi Dibatalkan / Gagal', 'step' => 0, 'badge' => 'badge--err'],
        ];
        $info = $statusMap[$ringkasan->status] ?? ['label' => strtoupper(str_replace('_', ' ', $ringkasan->status)), 'step' => 1, 'badge' => 'badge--neutral'];
        $isCancelled = $ringkasan->status === 'dibatalkan';
        $isPaidOrDone = in_array($ringkasan->status, ['dibayar', 'diproses', 'siap', 'selesai'], true);
    @endphp

    <header class="table-hero">
        <div class="table-hero__inner" style="max-width: 680px;">
            <div>
                <p class="table-hero__eyebrow">{{ $ringkasan->nama_cabang }} &middot; Meja {{ $ringkasan->nomor_meja }} ({{ ucfirst($ringkasan->area_meja) }})</p>
                <h1 class="table-hero__title">warkop soeharto</h1>
            </div>
            <a href="{{ route('pelanggan.order', $meja->kode_qr) }}" class="btn btn--outline btn--sm" style="border-color: var(--color-sandstone); color: var(--color-sandstone);">
                Kembali ke Menu
            </a>
        </div>
    </header>

    <main class="status-shell">
        @if ($errors->any())
            <div class="alert alert--err" role="alert">{{ $errors->first() }}</div>
        @endif

        {{-- Kartu Nomor Antrean / Status Gagal --}}
        <section @class(['ticket-card', 'ticket-card--cancelled' => $isCancelled]) aria-label="Nomor antrean pesanan">
            <p class="ws-eyebrow" style="color: var(--color-sandstone);">
                {{ $isCancelled ? 'Pesanan Dibatalkan' : 'Nomor Antrean Anda' }}
            </p>
            <div class="ticket-card__queue">{{ $ringkasan->no_antrean }}</div>
            <div style="font-size: 1.05rem; font-weight: 700;">{{ $ringkasan->nama_pelanggan }}</div>
            <div class="ticket-card__code">{{ $ringkasan->no_pesanan }}</div>
            <div style="margin-top: 12px;">
                <span class="badge {{ $info['badge'] }}" id="status-pill">{{ $info['label'] }}</span>
            </div>
        </section>

        {{-- Tampilan Gagal / Dibatalkan --}}
        @if ($isCancelled)
            <section class="ws-card" style="border-color: var(--status-err-border); margin-bottom: var(--sp-5);" role="alert">
                <p class="ws-eyebrow" style="color: var(--status-err-ink);">Transaksi Tidak Dilanjutkan</p>
                <h2 class="ws-card__title" style="color: var(--status-err-ink); margin-bottom: 8px;">Pesanan Anda Dibatalkan</h2>
                <p style="margin: 0 0 12px; font-size: 0.9rem;">
                    Alasan / keterangan: <strong>{{ $ringkasan->catatan ?: 'Dibatalkan oleh kasir atau waktu pembayaran habis.' }}</strong>
                </p>
                <a href="{{ route('pelanggan.order', $meja->kode_qr) }}" class="btn btn--primary">
                    Buat Pesanan Baru
                </a>
            </section>
        @endif

        {{-- Slip QR & Panduan Pembayaran di Kasir (Saat Menunggu Pembayaran) --}}
        @if ($ringkasan->status === 'menunggu_pembayaran')
            <section class="qr-slip" aria-label="Panduan pembayaran di kasir">
                <div class="qr-slip__code-box" aria-label="Kode QR nomor pesanan {{ $ringkasan->no_pesanan }}">
                    {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(144)->margin(0)->generate($ringkasan->no_pesanan) !!}
                </div>
                <div>
                    <p class="ws-eyebrow" style="color: var(--color-corten-deep);">Pembayaran Dilakukan di Kasir</p>
                    <h2 class="ws-card__title" style="margin-bottom: 6px;">Tunjukkan Kode Ini ke Kasir</h2>
                    <ol class="guide-steps">
                        <li>Datang ke meja kasir Warkop Soeharto.</li>
                        <li>Tunjukkan QR di samping atau sebutkan kode <strong>{{ $ringkasan->no_antrean }}</strong> (<span class="ws-mono">{{ $ringkasan->no_pesanan }}</span>).</li>
                        <li>Lakukan pembayaran <strong>Tunai</strong> atau <strong>QRIS Statis</strong>. Setelah kasir memvalidasi, status pesanan di halaman ini akan otomatis diperbarui.</li>
                    </ol>
                </div>
            </section>
        @endif

        {{-- Progres Pesanan Langsung --}}
        @if (! $isCancelled)
            <section class="ws-card" style="margin-bottom: var(--sp-5);" aria-label="Progres persiapan pesanan">
                <div class="ws-card__head">
                    <div>
                        <p class="ws-eyebrow">Pemantauan Otomatis Tiap 3 Detik</p>
                        <h2 class="ws-card__title">Progres Pesanan</h2>
                    </div>
                    <span class="badge badge--neutral ws-mono">{{ $info['step'] }}/5</span>
                </div>

                @php
                    $steps = [
                        1 => 'Menunggu verifikasi pembayaran di kasir (Tunai / QRIS Statis)',
                        2 => 'Pembayaran terverifikasi, masuk antrean dapur',
                        3 => 'Pesanan sedang disiapkan oleh dapur / barista',
                        4 => 'Pesanan siap diambil di counter self-service',
                        5 => 'Pesanan selesai diambil pelanggan',
                    ];
                @endphp

                <ol class="timeline">
                    @foreach ($steps as $num => $text)
                        <li @class([
                            'timeline__item',
                            'timeline__item--done' => $info['step'] > $num || ($info['step'] === 5 && $num === 5),
                            'timeline__item--active' => $info['step'] === $num && $num < 5,
                        ])>
                            <span class="timeline__dot">{{ $info['step'] > $num || ($info['step'] === 5 && $num === 5) ? '✓' : $num }}</span>
                            <span>{{ $text }}</span>
                        </li>
                    @endforeach
                </ol>

                @if ($ringkasan->status !== 'selesai')
                    <div style="margin-top: var(--sp-4); padding-top: var(--sp-4); border-top: 1px solid var(--color-driftwood); display: flex; flex-wrap: wrap; gap: 10px; align-items: center; justify-content: space-between;">
                        <button type="button" id="btn-notif" class="btn btn--outline btn--sm">
                            Aktifkan Notifikasi Panggilan HP
                        </button>
                        <span id="notif-hint" style="font-size: 0.78rem; color: var(--color-smoke);">
                            Halaman memuat ulang otomatis saat kasir atau dapur memperbarui status.
                        </span>
                    </div>
                @endif
            </section>
        @endif

        {{-- Rincian Pesanan & Info Pembayaran --}}
        <section class="ws-card" style="margin-bottom: var(--sp-5);" aria-label="Ringkasan item pesanan">
            <div class="ws-card__head">
                <h2 class="ws-card__title">Ringkasan Pesanan</h2>
                <span class="badge badge--neutral ws-mono">{{ $detailItems->sum('jumlah') }} porsi</span>
            </div>

            <ul class="receipt-list">
                @foreach ($detailItems as $detail)
                    <li class="receipt-list__item">
                        <div>
                            <strong>{{ $detail->jumlah }}x {{ $detail->menu->nama_menu }}</strong>
                            @if ($detail->catatan_item)
                                <div class="receipt-list__note">Catatan: {{ $detail->catatan_item }}</div>
                            @endif
                        </div>
                        <span class="ws-mono" style="font-weight: 600;">
                            Rp {{ number_format($detail->jumlah * $detail->harga_satuan, 0, ',', '.') }}
                        </span>
                    </li>
                @endforeach
            </ul>

            <div class="cart-total-row" style="margin-top: var(--sp-4); margin-bottom: 0;">
                <strong>Total Tagihan</strong>
                <span class="cart-total-row__val">Rp {{ number_format($ringkasan->total_tagihan, 0, ',', '.') }}</span>
            </div>

            @if ($pembayaran)
                <div style="margin-top: var(--sp-4); padding-top: var(--sp-3); border-top: 1px solid var(--color-driftwood); font-size: 0.84rem; color: var(--color-smoke); display: grid; gap: 4px;">
                    <div>Metode Bayar: <strong style="color: var(--color-espresso);">{{ $pembayaran->metode === 'tunai' ? 'Tunai' : 'QRIS Statis (' . ($pembayaran->nama_merchant ?? 'Cabang') . ')' }}</strong></div>
                    <div>Kasir: <strong style="color: var(--color-espresso);">{{ $pembayaran->nama_kasir ?? '-' }}</strong> &middot; Waktu: <span class="ws-mono">{{ $pembayaran->waktu_bayar }}</span></div>
                    @if ($pembayaran->no_referensi)
                        <div>No. Referensi: <span class="ws-mono">{{ $pembayaran->no_referensi }}</span></div>
                    @endif
                </div>
            @endif
        </section>

        {{-- Aksi Bawah (Selesai / Pesan Lagi / Unduh Struk) --}}
        <section style="display: flex; flex-wrap: wrap; gap: 10px; justify-content: space-between; align-items: center;">
            <div style="display: flex; flex-wrap: wrap; gap: 10px;">
                <a href="{{ route('pelanggan.order', $meja->kode_qr) }}" class="btn btn--primary">
                    Pesan Lagi
                </a>
                @if ($isPaidOrDone && $pembayaran)
                    <a href="{{ route('pelanggan.order.struk', [$meja->kode_qr, $ringkasan->no_pesanan]) }}" class="btn btn--outline">
                        Unduh Struk (PDF)
                    </a>
                @endif
            </div>
            <a href="{{ route('pelanggan.order.status', [$meja->kode_qr, $ringkasan->no_pesanan]) }}" class="btn btn--ghost btn--sm">
                Muat Ulang Status
            </a>
        </section>
    </main>

    {{-- Pop-up Modal Pesanan Siap Diambil (Accessible, Escape to close) --}}
    <div id="ready-modal" class="ws-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="ready-modal-title" hidden>
        <div class="ws-modal">
            <p class="ws-eyebrow" style="color: var(--status-ok-ink);">Panggilan Pesanan Siap</p>
            <h2 id="ready-modal-title" class="ws-modal__title">Pesanan Siap Diambil!</h2>
            <p style="margin: 0 0 14px; font-size: 0.95rem;">
                Antrean <strong class="ws-mono">{{ $ringkasan->no_antrean }}</strong> atas nama <strong>{{ $ringkasan->nama_pelanggan }}</strong> (Meja {{ $ringkasan->nomor_meja }}) telah selesai disiapkan. Silakan ambil pesanan Anda di counter.
            </p>
            <div style="display: flex; flex-wrap: wrap; gap: 10px;">
                <button type="button" id="ready-modal-close" class="btn btn--primary" style="flex: 1;">
                    Siap, Saya Ambil Sekarang
                </button>
            </div>
        </div>
    </div>

    <script>
        const API_STATUS = @json(route('status.pelanggan.api', $ringkasan->no_pesanan));
        const currentStatus = @json($ringkasan->status);
        const lastPanggilanId = @json($panggilanTerakhir->id ?? null);
        const orderKey = @json('ready_seen_' . $ringkasan->no_pesanan . '_' . ($panggilanTerakhir->id ?? '0'));

        const readyModal = document.getElementById('ready-modal');
        const readyClose = document.getElementById('ready-modal-close');
        let lastFocused = null;

        function openReadyModal() {
            if (!readyModal) return;
            lastFocused = document.activeElement;
            readyModal.hidden = false;
            readyClose.focus();
            if ('vibrate' in navigator) {
                navigator.vibrate([250, 120, 250]);
            }
        }

        function closeReadyModal() {
            if (!readyModal) return;
            readyModal.hidden = true;
            sessionStorage.setItem(orderKey, '1');
            if (lastFocused && typeof lastFocused.focus === 'function') {
                lastFocused.focus();
            }
        }

        if (readyClose) {
            readyClose.addEventListener('click', closeReadyModal);
        }
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && readyModal && !readyModal.hidden) {
                closeReadyModal();
            }
        });

        // Tampilkan pop-up otomatis saat status sudah SIAP dan belum ditutup untuk panggilan ini
        if (currentStatus === 'siap' && !sessionStorage.getItem(orderKey)) {
            openReadyModal();
        }

        const btnNotif = document.getElementById('btn-notif');
        const notifHint = document.getElementById('notif-hint');
        if (btnNotif) {
            btnNotif.addEventListener('click', async () => {
                if ('Notification' in window) {
                    const perm = await Notification.requestPermission();
                    notifHint.textContent = perm === 'granted'
                        ? 'Notifikasi aktif. Anda akan diberi tahu saat pesanan siap diambil.'
                        : 'Izin notifikasi ditolak browser. Tetap pantau halaman ini atau layar TV.';
                } else {
                    notifHint.textContent = 'Browser ini tidak mendukung notifikasi web. Tetap pantau halaman ini.';
                }
            });
        }

        if (!['selesai', 'dibatalkan'].includes(currentStatus)) {
            setInterval(async () => {
                try {
                    const res = await fetch(API_STATUS, { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) return;
                    const data = await res.json();

                    const baruSiap = (data.status === 'siap' && currentStatus !== 'siap');
                    const panggilUlang = (data.panggilan_id && data.panggilan_id !== lastPanggilanId);

                    if ((baruSiap || panggilUlang) && 'Notification' in window && Notification.permission === 'granted') {
                        new Notification('Pesanan Siap Diambil | Warkop Soeharto', {
                            body: `Antrean ${data.no_antrean} (${data.nama_pelanggan}), silakan ambil pesanan Anda di counter.`
                        });
                    }

                    if (data.status !== currentStatus || panggilUlang) {
                        window.location.reload();
                    }
                } catch (_) {}
            }, 3000);
        }
    </script>
</body>
</html>
