<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Layar Antrean Pelanggan — Warkop Soeharto</title>
</head>
<body>
    <main>
        <header>
            <h1>{{ $cabang->nama_cabang ?? 'WARKOP SOEHARTO' }}</h1>
            <p>Sistem Self-Service — Ambil Pesanan di Counter &amp; Kembalikan Piring Setelah Selesai Makan</p>
            <p>Jam: <strong id="clock">{{ now()->format('H:i:s') }}</strong> (Update otomatis tiap 3 detik)</p>
            <hr>
        </header>

        <section>
            <h2>SEDANG DIPROSES</h2>
            <div id="tv-diproses"></div>
        </section>

        <hr>

        <section>
            <h2>SIAP DIAMBIL DI COUNTER!</h2>
            <div id="tv-siap"></div>
        </section>
    </main>

    <script>
        const INITIAL_TV = @json($antrean);
        const API_TV = @json(route('antrean.tv.api', ['cabangId' => $cabangId]));
        let lastSiapKeys = new Set();

        function esc(s) {
            return String(s ?? '').replace(/[&<>"']/g, m => ({
                '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'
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
                gain.gain.setValueAtTime(0.25, ctx.currentTime);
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
                ? '<ul>' + diproses.map(r => `<li><strong>${esc(r.no_antrean)}</strong> — ${esc(r.nama_pelanggan)}</li>`).join('') + '</ul>'
                : '<p><em>Belum ada pesanan diproses.</em></p>';

            const currentKeys = new Set();
            let adaPanggilanBaru = false;
            siap.forEach(r => {
                const key = r.no_antrean + '|' + (r.waktu_panggil_terakhir || '');
                currentKeys.add(key);
                if (!firstLoad && !lastSiapKeys.has(key)) adaPanggilanBaru = true;
            });
            lastSiapKeys = currentKeys;
            if (adaPanggilanBaru) playDing();

            document.getElementById('tv-siap').innerHTML = siap.length
                ? '<ul>' + siap.map(r => `<li><strong>${esc(r.no_antrean)} — ${esc(r.nama_pelanggan)}</strong> (Silakan Ambil di Counter)</li>`).join('') + '</ul>'
                : '<p><em>Belum ada pesanan siap diambil.</em></p>';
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
