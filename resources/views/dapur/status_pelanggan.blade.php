<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Status Pesanan {{ $pesanan->no_antrean }} | Warkop Soeharto</title>
    @include('partials.design-head')
    <link rel="stylesheet" href="{{ asset('css/pelanggan-app.css') }}">
</head>
<body class="pelanggan-app">
    @php
        $langkah = [
            'menunggu_pembayaran' => ['label' => 'Silakan Bayar di Kasir (Tunai / QRIS Statis)', 'step' => 1, 'badge' => 'badge--warn'],
            'dibayar'             => ['label' => 'Pembayaran Terverifikasi, Masuk Antrean Dapur', 'step' => 2, 'badge' => 'badge--corten'],
            'diproses'            => ['label' => 'Pesanan Sedang Disiapkan', 'step' => 3, 'badge' => 'badge--warn'],
            'siap'                => ['label' => 'Pesanan Siap Diambil di Counter', 'step' => 4, 'badge' => 'badge--ok'],
            'selesai'             => ['label' => 'Pesanan Sudah Diambil', 'step' => 5, 'badge' => 'badge--ok'],
            'dibatalkan'          => ['label' => 'Pesanan Dibatalkan', 'step' => 0, 'badge' => 'badge--err'],
        ];
        $info = $langkah[$pesanan->status] ?? ['label' => $pesanan->status, 'step' => 1, 'badge' => 'badge--neutral'];
        $isCancelled = $pesanan->status === 'dibatalkan';
    @endphp

    <header class="table-hero">
        <div class="table-hero__inner" style="max-width: 680px;">
            <div>
                <p class="table-hero__eyebrow">{{ $pesanan->nama_cabang }} &middot; Pantau Status Pesanan</p>
                <h1 class="table-hero__title">warkop soeharto</h1>
            </div>
            <a href="{{ route('antrean.tv') }}" class="btn btn--outline btn--sm" style="border-color: var(--color-sandstone); color: var(--color-sandstone);">
                Layar Antrean TV
            </a>
        </div>
    </header>

    <main class="status-shell">
        <section @class(['ticket-card', 'ticket-card--cancelled' => $isCancelled])>
            <p class="ws-eyebrow" style="color: var(--color-sandstone);">Nomor Antrean Anda</p>
            <div class="ticket-card__queue">{{ $pesanan->no_antrean }}</div>
            <div style="font-size: 1.05rem; font-weight: 700;">{{ $pesanan->nama_pelanggan }}</div>
            <div class="ticket-card__code">
                {{ $pesanan->no_pesanan }}
                @if ($pesanan->nomor_meja)
                    &middot; Meja {{ $pesanan->nomor_meja }} ({{ ucfirst($pesanan->area_meja) }})
                @endif
            </div>
            <div style="margin-top: 12px;">
                <span class="badge {{ $info['badge'] }}">{{ $info['label'] }}</span>
            </div>
        </section>

        @if ($pesanan->status === 'menunggu_pembayaran')
            <section class="qr-slip" aria-label="Panduan pembayaran kasir">
                <div class="qr-slip__code-box">
                    {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(144)->margin(0)->generate($pesanan->no_pesanan) !!}
                </div>
                <div>
                    <p class="ws-eyebrow" style="color: var(--color-corten-deep);">Bayar di Kasir</p>
                    <h2 class="ws-card__title" style="margin-bottom: 6px;">Tunjukkan Kode Pesanan ke Kasir</h2>
                    <ol class="guide-steps">
                        <li>Datang ke meja kasir Warkop Soeharto.</li>
                        <li>Sebutkan antrean <strong>{{ $pesanan->no_antrean }}</strong> atau tunjukkan QR di samping.</li>
                        <li>Selesaikan pembayaran Tunai atau QRIS Statis.</li>
                    </ol>
                </div>
            </section>
        @endif

        @if (! $isCancelled)
            <section class="ws-card" style="margin-bottom: var(--sp-5);">
                <div class="ws-card__head">
                    <h2 class="ws-card__title">Progres Pesanan</h2>
                    <span class="badge badge--neutral ws-mono">{{ $info['step'] }}/5</span>
                </div>
                @php
                    $steps = [
                        1 => 'Pembayaran di Kasir (Tunai / QRIS Statis)',
                        2 => 'Pesanan Masuk Antrean Dapur',
                        3 => 'Sedang Dimasak / Diracik',
                        4 => 'Pesanan Siap, Ambil di Counter',
                        5 => 'Pesanan Selesai Diambil',
                    ];
                @endphp
                <ol class="timeline">
                    @foreach ($steps as $num => $teks)
                        <li @class([
                            'timeline__item',
                            'timeline__item--done' => $info['step'] > $num || ($info['step'] === 5 && $num === 5),
                            'timeline__item--active' => $info['step'] === $num && $num < 5,
                        ])>
                            <span class="timeline__dot">{{ $info['step'] > $num || ($info['step'] === 5 && $num === 5) ? '✓' : $num }}</span>
                            <span>{{ $teks }}</span>
                        </li>
                    @endforeach
                </ol>

                @if ($pesanan->status !== 'selesai')
                    <div style="margin-top: var(--sp-4); padding-top: var(--sp-4); border-top: 1px solid var(--color-driftwood);">
                        <button id="btn-notif" type="button" class="btn btn--outline btn--sm">Aktifkan Notifikasi &amp; Getaran HP</button>
                        <p id="notif-hint" style="margin: 8px 0 0; font-size: 0.8rem; color: var(--color-smoke);">
                            Halaman memantau otomatis setiap 3 detik tanpa login.
                        </p>
                    </div>
                @endif
            </section>
        @endif

        <section class="ws-card">
            <div class="ws-card__head">
                <h2 class="ws-card__title">Rincian Item Pesanan</h2>
                <span class="badge badge--neutral ws-mono">{{ count($items) }} menu</span>
            </div>
            <ul class="receipt-list">
                @foreach ($items as $it)
                    <li class="receipt-list__item">
                        <div>
                            <strong>{{ $it->jumlah }}x {{ $it->nama_menu }}</strong>
                            @if ($it->catatan_item)
                                <div class="receipt-list__note">Catatan: {{ $it->catatan_item }}</div>
                            @endif
                        </div>
                        <span class="ws-mono" style="font-weight: 600;">
                            Rp {{ number_format($it->jumlah * $it->harga_satuan, 0, ',', '.') }}
                        </span>
                    </li>
                @endforeach
            </ul>
        </section>
    </main>

    <div id="ready-modal" class="ws-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="ready-modal-title" hidden>
        <div class="ws-modal">
            <p class="ws-eyebrow" style="color: var(--status-ok-ink);">Panggilan Counter</p>
            <h2 id="ready-modal-title" class="ws-modal__title">Pesanan Siap Diambil!</h2>
            <p style="margin: 0 0 16px; font-size: 0.94rem;">
                Antrean <strong class="ws-mono">{{ $pesanan->no_antrean }}</strong> atas nama <strong>{{ $pesanan->nama_pelanggan }}</strong> sudah siap. Silakan ambil pesanan Anda di counter.
            </p>
            <button type="button" id="ready-modal-close" class="btn btn--primary btn--full">Baik, Saya Ambil</button>
        </div>
    </div>

    <script>
        const API_STATUS = @json(route('status.pelanggan.api', $pesanan->no_pesanan));
        const currentStatus = @json($pesanan->status);
        const lastPanggilanId = @json($panggilan_terakhir->id ?? null);
        const readyKey = @json('pub_ready_' . $pesanan->no_pesanan . '_' . ($panggilan_terakhir->id ?? '0'));

        const modal = document.getElementById('ready-modal');
        const closeBtn = document.getElementById('ready-modal-close');
        if (currentStatus === 'siap' && !sessionStorage.getItem(readyKey) && modal) {
            modal.hidden = false;
            closeBtn.focus();
            if ('vibrate' in navigator) navigator.vibrate([250, 120, 250]);
        }
        if (closeBtn) {
            closeBtn.addEventListener('click', () => {
                modal.hidden = true;
                sessionStorage.setItem(readyKey, '1');
            });
        }
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && modal && !modal.hidden) {
                modal.hidden = true;
                sessionStorage.setItem(readyKey, '1');
            }
        });

        const btnNotif = document.getElementById('btn-notif');
        const notifHint = document.getElementById('notif-hint');
        if (btnNotif) {
            btnNotif.addEventListener('click', async () => {
                if ('Notification' in window) {
                    const perm = await Notification.requestPermission();
                    notifHint.textContent = perm === 'granted'
                        ? 'Notifikasi aktif. Anda akan diberi tahu saat pesanan siap.'
                        : 'Izin notifikasi ditolak; pantau halaman ini atau dengarkan panggilan counter.';
                }
            });
        }

        if (!['selesai', 'dibatalkan'].includes(currentStatus)) {
            setInterval(async () => {
                try {
                    const res = await fetch(API_STATUS, { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) return;
                    const data = await res.json();
                    const panggilUlang = (data.panggilan_id && data.panggilan_id !== lastPanggilanId);
                    if (data.status !== currentStatus || panggilUlang) {
                        window.location.reload();
                    }
                } catch (_) {}
            }, 3000);
        }
    </script>
</body>
</html>
