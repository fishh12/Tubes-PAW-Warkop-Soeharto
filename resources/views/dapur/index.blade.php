<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Layar Antrean Dapur &amp; Barista | Warkop Soeharto</title>
    @include('partials.design-head')
    <link rel="stylesheet" href="{{ asset('css/dapur-kds.css') }}">
</head>
<body>
    <a href="#kds-main" class="skip-link">Langsung ke papan antrean dapur</a>

    <header class="ws-topbar">
        <div class="ws-topbar__inner">
            <a href="{{ route('dapur.antrean.index') }}" class="ws-topbar__brand">
                <span class="ws-topbar__wordmark">warkop soeharto</span>
                <span class="ws-topbar__role">Dapur &amp; Barista</span>
            </a>

            <nav class="ws-topbar__nav" aria-label="Navigasi Dapur">
                <a href="{{ route('dapur.antrean.index') }}" class="ws-topbar__link ws-topbar__link--active">Layar Dapur</a>
                @if (auth()->check() && in_array(auth()->user()->role, ['dapur_barista', 'owner'], true))
                    <a href="{{ route('stok.bahan-baku.index') }}" class="ws-topbar__link">Bahan Baku</a>
                    <a href="{{ route('stok.mutasi.index') }}" class="ws-topbar__link">Mutasi Stok</a>
                @endif
                @if (auth()->check() && auth()->user()->role === 'kasir')
                    <a href="{{ route('kasir.dashboard') }}" class="ws-topbar__link">Kembali ke Kasir</a>
                @elseif (auth()->check() && auth()->user()->role === 'owner')
                    <a href="{{ route('owner.dashboard') }}" class="ws-topbar__link">Panel Owner</a>
                @endif
                <a href="{{ route('antrean.tv', ['cabangId' => $cabangId ?? 1]) }}" target="_blank" rel="noopener" class="ws-topbar__link">
                    Buka Layar TV
                </a>
                @auth
                    <span class="ws-topbar__user">{{ auth()->user()->nama }}</span>
                    <form method="POST" action="{{ route('logout') }}" style="margin: 0;">
                        @csrf
                        <button type="submit" class="ws-topbar__logout">Keluar</button>
                    </form>
                @endauth
            </nav>
        </div>
    </header>

    <main id="kds-main" class="kds-wrap">
        @if (session('success'))
            <div class="alert alert--ok" role="status">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert--err" role="alert">{{ session('error') }}</div>
        @endif

        <div class="kds-head">
            <div>
                <p class="ws-eyebrow">Kitchen Display System &middot; Antrean Terverifikasi Lunas</p>
                <h1 class="ws-display-title">Antrean Dapur &amp; Barista</h1>
                <p class="kds-head__sync">
                    Sinkron otomatis tiap 3 detik &middot; Pembaruan terakhir: <strong id="last-sync">{{ now()->format('H:i:s') }}</strong>
                </p>
            </div>

            <div class="kds-summary-strip" aria-live="polite">
                <div class="kds-stat-pill">
                    <div class="kds-stat-pill__label">Antrean Masuk</div>
                    <div class="kds-stat-pill__nums">
                        <span id="cnt-baru">0</span> tiket &middot; <span id="menu-baru">0</span> menu
                    </div>
                </div>
                <div class="kds-stat-pill">
                    <div class="kds-stat-pill__label">Sedang Diproses</div>
                    <div class="kds-stat-pill__nums">
                        <span id="cnt-diproses">0</span> tiket &middot; <span id="menu-diproses">0</span> menu
                    </div>
                </div>
                <div class="kds-stat-pill">
                    <div class="kds-stat-pill__label">Siap Diambil</div>
                    <div class="kds-stat-pill__nums">
                        <span id="cnt-siap">0</span> tiket &middot; <span id="menu-siap">0</span> menu
                    </div>
                </div>
            </div>
        </div>

        <div class="kds-grid">
            <section class="kds-col" aria-label="Antrean pesanan baru">
                <div class="kds-col__head kds-col__head--baru">
                    <span>1. Antrean Dibayar</span>
                    <span class="ws-mono" id="col-badge-baru">0</span>
                </div>
                <div id="col-baru" class="kds-list"></div>
            </section>

            <section class="kds-col" aria-label="Pesanan sedang diproses">
                <div class="kds-col__head kds-col__head--diproses">
                    <span>2. Sedang Diproses</span>
                    <span class="ws-mono" id="col-badge-diproses">0</span>
                </div>
                <div id="col-diproses" class="kds-list"></div>
            </section>

            <section class="kds-col" aria-label="Pesanan siap diambil">
                <div class="kds-col__head kds-col__head--siap">
                    <span>3. Siap Diambil / Diantar</span>
                    <span class="ws-mono" id="col-badge-siap">0</span>
                </div>
                <div id="col-siap" class="kds-list"></div>
            </section>
        </div>
    </main>

    {{-- Pop-up Konfirmasi Panggilan Pelanggan --}}
    @if (session('notif_panggilan'))
        <div id="kds-call-modal" class="ws-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="kds-call-title">
            <div class="ws-modal">
                <p class="ws-eyebrow" style="color: var(--status-ok-ink);">Notifikasi Pelanggan Terkirim</p>
                <h2 id="kds-call-title" class="ws-modal__title">Pelanggan Diberitahu</h2>
                <p style="margin: 0 0 16px; font-size: 0.94rem;">{{ session('notif_panggilan') }}</p>
                <button type="button" id="kds-call-close" class="btn btn--primary btn--full">Tutup</button>
            </div>
        </div>
    @endif

    <script>
        const INITIAL_DATA = @json($antrean);
        const BOLEH_AKSI = @json($bolehAksi);
        const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').content;
        const API_URL = @json(route('dapur.antrean.api', $cabangId ? ['cabang_id' => $cabangId] : []));

        const callModal = document.getElementById('kds-call-modal');
        const callClose = document.getElementById('kds-call-close');
        if (callModal && callClose) {
            callClose.focus();
            const hideCallModal = () => { callModal.hidden = true; };
            callClose.addEventListener('click', hideCallModal);
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && !callModal.hidden) hideCallModal();
            });
        }

        function esc(str) {
            return String(str ?? '').replace(/[&<>"']/g, (m) => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
            }[m]));
        }

        function countPortions(list) {
            return list.reduce((sum, card) => {
                const itemsTotal = (card.items || []).reduce((acc, it) => acc + (parseInt(it.jumlah, 10) || 0), 0);
                return sum + itemsTotal;
            }, 0);
        }

        function renderCard(c) {
            const mejaBadge = c.nomor_meja
                ? `<span class="badge badge--neutral">Meja ${esc(c.nomor_meja)} (${esc(c.area_meja)})</span>`
                : `<span class="badge badge--neutral">Takeaway / Kasir</span>`;

            const metodeText = c.metode_bayar === 'qris_statis'
                ? 'QRIS Statis'
                : (c.metode_bayar === 'tunai' ? 'Tunai' : 'Lunas');

            const catatanUmum = c.catatan_pesanan
                ? `<div class="order-slip__note">Catatan pesanan: ${esc(c.catatan_pesanan)}</div>`
                : '';

            const itemsHtml = (c.items || []).map((it) => `
                <li class="order-slip__item">
                    <div>
                        <div class="order-slip__item-name">${esc(it.jumlah)}x ${esc(it.nama_menu)}</div>
                        ${it.catatan_item ? `<div class="order-slip__item-note">Catatan: ${esc(it.catatan_item)}</div>` : ''}
                    </div>
                    <span class="badge badge--neutral">${esc(it.nama_kategori)}</span>
                </li>
            `).join('');

            let actionsHtml = '';
            if (BOLEH_AKSI) {
                if (c.status_tiket === 'baru') {
                    actionsHtml = `
                        <div class="order-slip__actions">
                            <form method="POST" action="/dapur/tiket/${c.tiket_id}/mulai">
                                <input type="hidden" name="_token" value="${CSRF_TOKEN}">
                                <button type="submit" class="btn btn--primary btn--full">Mulai Proses</button>
                            </form>
                        </div>`;
                } else if (c.status_tiket === 'diproses') {
                    actionsHtml = `
                        <div class="order-slip__actions">
                            <form method="POST" action="/dapur/tiket/${c.tiket_id}/siap">
                                <input type="hidden" name="_token" value="${CSRF_TOKEN}">
                                <input type="hidden" name="kanal" value="keduanya">
                                <button type="submit" class="btn btn--primary btn--full">Tandai Siap &amp; Beri Tahu Pelanggan</button>
                            </form>
                        </div>`;
                } else if (c.status_tiket === 'siap') {
                    actionsHtml = `
                        <div class="order-slip__actions">
                            <form method="POST" action="/dapur/tiket/${c.tiket_id}/panggil" class="order-slip__recall">
                                <input type="hidden" name="_token" value="${CSRF_TOKEN}">
                                <select name="kanal" class="form-select" aria-label="Pilih kanal panggilan">
                                    <option value="keduanya">Layar + HP + Mic</option>
                                    <option value="layar_dan_notifikasi">Layar + HP</option>
                                    <option value="wireless_mic">Mic Saja</option>
                                </select>
                                <button type="submit" class="btn btn--outline btn--sm">Panggil (${c.jumlah_panggil}x)</button>
                            </form>
                            <form method="POST" action="/dapur/tiket/${c.tiket_id}/diserahkan">
                                <input type="hidden" name="_token" value="${CSRF_TOKEN}">
                                <button type="submit" class="btn btn--espresso btn--full">Sudah Diambil / Diantar</button>
                            </form>
                        </div>`;
                }
            }

            return `
                <article class="order-slip">
                    <div class="order-slip__top">
                        <div>
                            <div class="order-slip__queue">${esc(c.no_antrean)}</div>
                            <div class="order-slip__name">${esc(c.nama_pelanggan)}</div>
                        </div>
                        <div class="order-slip__meta">
                            ${mejaBadge}
                            <span class="badge badge--corten">${esc(metodeText)}</span>
                            <span>Masuk ${esc((c.waktu_masuk || '').slice(11, 16))}</span>
                            ${c.nama_petugas_dapur ? `<span>Staf: ${esc(c.nama_petugas_dapur)}</span>` : ''}
                        </div>
                    </div>
                    ${catatanUmum}
                    <ul class="order-slip__items">${itemsHtml || '<li class="order-slip__item">Tidak ada rincian item</li>'}</ul>
                    ${actionsHtml}
                </article>
            `;
        }

        function renderAll(data) {
            ['baru', 'diproses', 'siap'].forEach((st) => {
                const list = data[st] || [];
                const portions = countPortions(list);
                document.getElementById('cnt-' + st).textContent = list.length;
                document.getElementById('menu-' + st).textContent = portions;
                document.getElementById('col-badge-' + st).textContent = list.length + ' tiket';
                const el = document.getElementById('col-' + st);
                el.innerHTML = list.length
                    ? list.map(renderCard).join('')
                    : '<div class="kds-empty">Belum ada pesanan pada tahap ini.</div>';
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
                console.warn('Gagal menyinkronkan antrean dapur:', e);
            }
        }, 3000);
    </script>
</body>
</html>
