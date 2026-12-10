<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Layar Antrean Pelanggan | Warkop Soeharto</title>
    @include('partials.design-head')
    <link rel="stylesheet" href="{{ asset('css/dapur-kds.css') }}">
</head>
<body class="tv-mode">
    <main class="tv-wrap">
        <header class="tv-header">
            <div>
                <p class="ws-eyebrow" style="color: #e4ded0;">Layar Panggilan Antrean Self-Service</p>
                <h1 class="tv-header__title">{{ $cabang->nama_cabang ?? 'warkop soeharto' }}</h1>
                <p class="tv-header__sub">
                    Ambil pesanan Anda di counter saat nomor antrean berpindah ke kolom Siap Diambil.
                </p>
            </div>
            <div id="clock" class="tv-clock" aria-live="off">{{ now()->format('H:i:s') }}</div>
        </header>

        <div class="tv-grid">
            <section class="tv-panel" aria-label="Pesanan sedang diproses">
                <h2 class="tv-panel__title">Sedang Disiapkan</h2>
                <div id="tv-diproses" class="tv-cards-proc"></div>
            </section>

            <section class="tv-panel tv-panel--ready" aria-label="Pesanan siap diambil" aria-live="polite">
                <h2 class="tv-panel__title">Siap Diambil di Counter</h2>
                <div id="tv-siap" class="tv-cards-ready"></div>
            </section>
        </div>
    </main>

    <script>
        const INITIAL_TV = @json($antrean);
        const API_TV = @json(route('antrean.tv.api', ['cabangId' => $cabangId]));
        let lastSiapKeys = new Set();

        function esc(s) {
            return String(s ?? '').replace(/[&<>"']/g, (m) => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
            }[m]));
        }

        function playDing() {
            try {
                const ctx = new (window.AudioContext || window.webkitAudioContext)();
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(880, ctx.currentTime);
                osc.frequency.exponentialRampToValueAtTime(660, ctx.currentTime + 0.35);
                gain.gain.setValueAtTime(0.22, ctx.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.5);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start();
                osc.stop(ctx.currentTime + 0.5);
            } catch (_) {}
        }

        function renderTv(data, firstLoad = false) {
            const diproses = data.diproses || [];
            const siap = data.siap || [];

            document.getElementById('tv-diproses').innerHTML = diproses.length
                ? diproses.map((r) => `
                    <div class="tv-tile-proc">
                        <div class="tv-tile-proc__num">${esc(r.no_antrean)}</div>
                        <div class="tv-tile-proc__name">${esc(r.nama_pelanggan)}</div>
                    </div>
                `).join('')
                : '<div class="tv-empty" style="grid-column: 1 / -1;">Belum ada pesanan sedang disiapkan.</div>';

            const currentKeys = new Set();
            let adaPanggilanBaru = false;
            siap.forEach((r) => {
                const key = r.no_antrean + '|' + (r.waktu_panggil_terakhir || '');
                currentKeys.add(key);
                if (!firstLoad && !lastSiapKeys.has(key)) adaPanggilanBaru = true;
            });
            lastSiapKeys = currentKeys;
            if (adaPanggilanBaru) playDing();

            document.getElementById('tv-siap').innerHTML = siap.length
                ? siap.map((r) => `
                    <div class="tv-tile-ready">
                        <div class="tv-tile-ready__num">${esc(r.no_antrean)}</div>
                        <div class="tv-tile-ready__name">${esc(r.nama_pelanggan)}</div>
                        <div style="font-size: 0.85rem; color: var(--color-smoke); margin-top: 2px;">
                            ${r.nomor_meja ? 'Meja ' + esc(r.nomor_meja) : 'Takeaway'}
                        </div>
                        <span class="tv-tile-ready__cta">Ambil di Counter</span>
                    </div>
                `).join('')
                : '<div class="tv-empty" style="grid-column: 1 / -1;">Belum ada pesanan siap diambil.</div>';
        }

        renderTv(INITIAL_TV, true);

        setInterval(async () => {
            try {
                const res = await fetch(API_TV, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                const json = await res.json();
                renderTv(json.data, false);
                document.getElementById('clock').textContent = json.updated_at;
            } catch (_) {}
        }, 3000);
    </script>
</body>
</html>
