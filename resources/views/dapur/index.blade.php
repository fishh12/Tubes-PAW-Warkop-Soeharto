<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Layar Antrean Dapur / Barista — Warkop Soeharto</title>
</head>
<body>
    <header>
        <nav>
            <strong>Warkop Soeharto (Dapur &amp; Antrean)</strong> |
            <a href="{{ route('dapur.antrean.index') }}">Layar Dapur</a> |
            <a href="{{ route('antrean.tv') }}" target="_blank">Buka Layar TV</a>
            @auth
                | Login: {{ auth()->user()->nama }} ({{ auth()->user()->role }})
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit">Logout</button>
                </form>
            @endauth
        </nav>
        <hr>
    </header>

    <main>
        @if (session('success'))
            <p role="status"><strong>[BERHASIL]</strong> {{ session('success') }}</p>
        @endif
        @if (session('error'))
            <p role="alert"><strong>[GAGAL]</strong> {{ session('error') }}</p>
        @endif

        <h1>Antrean Dapur &amp; Barista</h1>
        <p>
            Auto-refresh setiap 3 detik | Terakhir diperbarui:
            <strong id="last-sync">{{ now()->format('H:i:s') }}</strong>
        </p>
        <p>
            Baru: <strong id="cnt-baru">{{ count($antrean['baru']) }}</strong> |
            Diproses: <strong id="cnt-diproses">{{ count($antrean['diproses']) }}</strong> |
            Siap: <strong id="cnt-siap">{{ count($antrean['siap']) }}</strong>
        </p>

        <hr>

        <section>
            <h2>1. Pesanan Baru (Menunggu)</h2>
            <div id="col-baru"></div>
        </section>

        <hr>

        <section>
            <h2>2. Sedang Diproses (Masak / Racik)</h2>
            <div id="col-diproses"></div>
        </section>

        <hr>

        <section>
            <h2>3. Siap Diambil di Counter (Self-Service)</h2>
            <div id="col-siap"></div>
        </section>
    </main>

    <script>
        const INITIAL_DATA = @json($antrean);
        const BOLEH_AKSI = @json($bolehAksi);
        const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').content;
        const API_URL = @json(route('dapur.antrean.api', $cabangId ? ['cabang_id' => $cabangId] : []));

        function esc(str) {
            return String(str ?? '').replace(/[&<>"']/g, m => ({
                '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'
            }[m]));
        }

        function renderCard(c) {
            const mejaInfo = c.nomor_meja
                ? `Meja ${esc(c.nomor_meja)} (${esc(c.area_meja)})`
                : 'Order Kasir';

            const catatanUmum = c.catatan_pesanan
                ? `<p>Catatan Pesanan: <em>${esc(c.catatan_pesanan)}</em></p>`
                : '';

            const itemsHtml = (c.items || []).map(it => `
                <li>
                    <strong>${esc(it.jumlah)}x ${esc(it.nama_menu)}</strong> [${esc(it.nama_kategori)}]
                    ${it.catatan_item ? `<br>Catatan item: <em>${esc(it.catatan_item)}</em>` : ''}
                </li>
            `).join('');

            let actionsHtml = '';
            if (BOLEH_AKSI) {
                if (c.status_tiket === 'baru') {
                    actionsHtml = `
                        <form method="POST" action="/dapur/tiket/${c.tiket_id}/mulai">
                            <input type="hidden" name="_token" value="${CSRF_TOKEN}">
                            <button type="submit">Mulai Masak / Racik</button>
                        </form>`;
                } else if (c.status_tiket === 'diproses') {
                    actionsHtml = `
                        <form method="POST" action="/dapur/tiket/${c.tiket_id}/siap">
                            <input type="hidden" name="_token" value="${CSRF_TOKEN}">
                            <input type="hidden" name="kanal" value="keduanya">
                            <button type="submit">Tandai SIAP &amp; Panggil Pelanggan</button>
                        </form>`;
                } else if (c.status_tiket === 'siap') {
                    actionsHtml = `
                        <form method="POST" action="/dapur/tiket/${c.tiket_id}/panggil">
                            <input type="hidden" name="_token" value="${CSRF_TOKEN}">
                            <select name="kanal">
                                <option value="keduanya">Layar + HP + Mic</option>
                                <option value="layar_dan_notifikasi">Layar + HP saja</option>
                                <option value="wireless_mic">Wireless Mic saja</option>
                            </select>
                            <button type="submit">Panggil Ulang (${c.jumlah_panggil}x)</button>
                        </form>
                        <form method="POST" action="/dapur/tiket/${c.tiket_id}/diserahkan">
                            <input type="hidden" name="_token" value="${CSRF_TOKEN}">
                            <button type="submit">Sudah Diambil Pelanggan (Selesai)</button>
                        </form>`;
                }
            }

            return `
                <article>
                    <fieldset>
                        <legend><strong>${esc(c.no_antrean)} — ${esc(c.nama_pelanggan)}</strong></legend>
                        <p>
                            No: ${esc(c.no_pesanan)} | Asal: ${mejaInfo} |
                            Masuk: ${esc((c.waktu_masuk || '').slice(11, 16))}
                            ${c.nama_petugas_dapur ? `| Petugas: ${esc(c.nama_petugas_dapur)}` : ''}
                        </p>
                        ${catatanUmum}
                        <ul>${itemsHtml || '<li>Tidak ada item</li>'}</ul>
                        ${actionsHtml}
                    </fieldset>
                </article>
            `;
        }

        function renderAll(data) {
            ['baru', 'diproses', 'siap'].forEach(st => {
                const list = data[st] || [];
                document.getElementById('cnt-' + st).textContent = list.length;
                const el = document.getElementById('col-' + st);
                el.innerHTML = list.length
                    ? list.map(renderCard).join('')
                    : '<p><em>Belum ada pesanan.</em></p>';
            });
        }

        renderAll(INITIAL_DATA);

        setInterval(async () => {
            try {
                const res = await fetch(API_URL, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                const json = await res.json();
                renderAll(json.data);
                document.getElementById('last-sync').textContent = json.updated_at;
            } catch (e) {
                console.warn('Gagal refresh antrean:', e);
            }
        }, 3000);
    </script>
</body>
</html>
