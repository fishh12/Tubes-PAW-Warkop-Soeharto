<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesan Mandiri Meja {{ $meja->nomor_meja }} | Warkop Soeharto</title>
    @include('partials.design-head')
    <link rel="stylesheet" href="{{ asset('css/pelanggan-app.css') }}">
</head>
<body class="pelanggan-app">
    @php
        $totalItems = collect($cart)->sum('jumlah');
    @endphp

    <a href="#daftar-menu" class="skip-link">Langsung ke daftar menu</a>

    <header class="table-hero">
        <div class="table-hero__inner">
            <div>
                <p class="table-hero__eyebrow">Pesan Mandiri QR Meja &middot; {{ $meja->cabang->nama_cabang }}</p>
                <h1 class="table-hero__title">warkop soeharto</h1>
                <div class="table-hero__meta">
                    <span class="table-pill">Meja {{ $meja->nomor_meja }}</span>
                    <span class="table-pill table-pill--ghost">Area {{ ucfirst($meja->area) }}</span>
                    <span class="table-pill table-pill--ghost">{{ $meja->kode_qr }}</span>
                </div>
            </div>
            <div>
                <a href="{{ route('antrean.tv', ['cabangId' => $meja->cabang_id]) }}" class="btn btn--outline" style="border-color: var(--color-sandstone); color: var(--color-sandstone);">
                    Lihat Layar Antrean
                </a>
            </div>
        </div>
    </header>

    <main class="order-shell">
        <div id="daftar-menu">
            {{-- Ringkasan Meja & Nama Pemesan di Awal --}}
            <section class="guest-strip" aria-label="Informasi meja dan pemesan">
                <div>
                    <div class="guest-strip__label">Nomor Meja</div>
                    <div class="guest-strip__val">Meja {{ $meja->nomor_meja }}</div>
                </div>
                <div>
                    <div class="guest-strip__label">Keterangan Area</div>
                    <div class="guest-strip__val">{{ ucfirst($meja->area) }} ({{ $meja->cabang->nama_cabang }})</div>
                </div>
                <div>
                    <label for="quick_nama_pemesan" class="guest-strip__label" style="display:block;">Nama Pemesan</label>
                    <input
                        type="text"
                        id="quick_nama_pemesan"
                        class="form-input"
                        style="min-height: 38px; padding: 6px 10px; margin-top: 4px; font-size: 0.9rem;"
                        value="{{ old('nama_pelanggan') }}"
                        placeholder="Tulis nama Anda untuk panggilan"
                        maxlength="100"
                    >
                </div>
            </section>

            @if (session('success'))
                <div class="alert alert--ok" role="status">{{ session('success') }}</div>
            @endif

            @if ($errors->any())
                <div class="alert alert--err" role="alert">
                    <strong>Periksa kembali pesanan Anda:</strong>
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Pencarian & Filter Kategori --}}
            <div class="menu-controls" role="region" aria-label="Filter menu">
                <div class="menu-search-row">
                    <label for="menu-search" class="sr-only">Cari nama menu</label>
                    <input
                        type="search"
                        id="menu-search"
                        class="form-input"
                        placeholder="Cari kopi, teh, mie, atau camilan..."
                    >
                </div>
                <div class="cat-strip" role="group" aria-label="Filter kategori menu">
                    <button type="button" class="cat-chip" data-cat="all" aria-pressed="true">Semua Menu</button>
                    @foreach ($kategoriList as $kategori)
                        @if ($kategori->menu->isNotEmpty())
                            <button type="button" class="cat-chip" data-cat="cat-{{ $kategori->id }}" aria-pressed="false">
                                {{ $kategori->nama_kategori }}
                            </button>
                        @endif
                    @endforeach
                </div>
            </div>

            {{-- Daftar Menu Per Kategori --}}
            @php $adaMenu = false; @endphp
            @foreach ($kategoriList as $kategori)
                @if ($kategori->menu->isNotEmpty())
                    @php
                        $adaMenu = true;
                        $katLower = strtolower($kategori->nama_kategori);
                        $isMinuman = str_contains($katLower, 'minum') || str_contains($katLower, 'kopi') || str_contains($katLower, 'teh') || str_contains($katLower, 'drink');
                        $quickOptions = $isMinuman
                            ? ['Panas', 'Dingin', 'Less Sugar', 'Es Sedikit']
                            : ['Tidak Pedas', 'Sedang', 'Pedas'];
                    @endphp
                    <section class="menu-category" data-category="cat-{{ $kategori->id }}">
                        <div class="menu-category__head">
                            <h2 class="menu-category__title">{{ $kategori->nama_kategori }}</h2>
                            <span class="menu-category__count">{{ $kategori->menu->count() }} pilihan</span>
                        </div>

                        <div class="menu-grid">
                            @foreach ($kategori->menu as $menu)
                                @php
                                    $hasPhoto = $menu->foto_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($menu->foto_path);
                                @endphp
                                <article
                                    @class(['menu-card', 'menu-card--soldout' => ! $menu->tersedia])
                                    data-menu-name="{{ strtolower($menu->nama_menu . ' ' . ($menu->deskripsi ?? '')) }}"
                                >
                                    <div class="menu-card__media">
                                        @if ($hasPhoto)
                                            <img
                                                src="{{ asset('storage/' . $menu->foto_path) }}"
                                                alt="{{ $menu->nama_menu }}"
                                                width="400"
                                                height="250"
                                                loading="lazy"
                                            >
                                        @else
                                            <div class="menu-card__placeholder">
                                                <svg width="36" height="36" viewBox="0 0 36 36" fill="none" aria-hidden="true">
                                                    <path d="M8 15h15v7a7 7 0 0 1-7 7h-1a7 7 0 0 1-7-7v-7Z" stroke="#5c5a55" stroke-width="1.8"/>
                                                    <path d="M23 17h3a3 3 0 0 1 0 6h-3" stroke="#5c5a55" stroke-width="1.8"/>
                                                    <path d="M6 31h20" stroke="#5c5a55" stroke-width="1.8" stroke-linecap="round"/>
                                                </svg>
                                                <span>{{ $kategori->nama_kategori }}</span>
                                            </div>
                                        @endif

                                        @if (! $menu->tersedia)
                                            <span class="badge badge--err menu-card__soldout-tag">Habis</span>
                                        @endif
                                    </div>

                                    <div class="menu-card__body">
                                        <div class="menu-card__top">
                                            <h3 class="menu-card__name">{{ $menu->nama_menu }}</h3>
                                            <span class="menu-card__price">Rp {{ number_format($menu->harga, 0, ',', '.') }}</span>
                                        </div>

                                        @if ($menu->deskripsi)
                                            <p class="menu-card__desc">{{ $menu->deskripsi }}</p>
                                        @endif

                                        @if ($menu->tersedia)
                                            <form method="POST" action="{{ route('pelanggan.order.cart.add', $meja->kode_qr) }}" class="menu-card__form">
                                                @csrf
                                                <input type="hidden" name="menu_id" value="{{ $menu->id }}">

                                                <div class="note-chips" role="group" aria-label="Pilihan cepat untuk {{ $menu->nama_menu }}">
                                                    @foreach ($quickOptions as $opt)
                                                        <button
                                                            type="button"
                                                            class="note-chip"
                                                            data-target="note-menu-{{ $menu->id }}"
                                                            data-value="{{ $opt }}"
                                                            aria-pressed="false"
                                                        >
                                                            {{ $opt }}
                                                        </button>
                                                    @endforeach
                                                </div>

                                                <div>
                                                    <label for="note-menu-{{ $menu->id }}" class="sr-only">Catatan untuk {{ $menu->nama_menu }}</label>
                                                    <input
                                                        type="text"
                                                        id="note-menu-{{ $menu->id }}"
                                                        name="catatan_item"
                                                        class="form-input"
                                                        style="min-height: 40px; font-size: 0.86rem;"
                                                        placeholder="{{ $isMinuman ? 'Catatan: Panas / Dingin / gula...' : 'Catatan: Tidak pedas / sedang / lainnya...' }}"
                                                        maxlength="150"
                                                    >
                                                </div>

                                                <div class="qty-action-row">
                                                    <div class="stepper" aria-label="Jumlah {{ $menu->nama_menu }}">
                                                        <button type="button" class="stepper__btn" data-step="-1" data-input="qty-menu-{{ $menu->id }}" aria-label="Kurangi jumlah {{ $menu->nama_menu }}">-</button>
                                                        <input
                                                            type="number"
                                                            id="qty-menu-{{ $menu->id }}"
                                                            name="jumlah"
                                                            class="stepper__input"
                                                            value="1"
                                                            min="1"
                                                            max="50"
                                                            required
                                                            aria-label="Jumlah porsi {{ $menu->nama_menu }}"
                                                        >
                                                        <button type="button" class="stepper__btn" data-step="1" data-input="qty-menu-{{ $menu->id }}" aria-label="Tambah jumlah {{ $menu->nama_menu }}">+</button>
                                                    </div>
                                                    <button type="submit" class="btn btn--outline" style="flex: 1;">
                                                        Tambah ke Keranjang
                                                    </button>
                                                </div>
                                            </form>
                                        @else
                                            <button type="button" class="btn btn--ghost btn--full" disabled style="margin-top: auto;">
                                                Stok Habis Hari Ini
                                            </button>
                                        @endif
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endif
            @endforeach

            @if (! $adaMenu)
                <div class="ws-card empty-state">
                    <h2 class="empty-state__title">Menu Belum Tersedia</h2>
                    <p class="empty-state__text">Saat ini belum ada menu aktif yang ditampilkan. Silakan konfirmasi langsung ke kasir.</p>
                </div>
            @endif

            <div id="menu-no-match" class="ws-card empty-state" hidden>
                <h2 class="empty-state__title">Menu Tidak Ditemukan</h2>
                <p class="empty-state__text">Tidak ada menu yang cocok dengan kata kunci pencarian Anda.</p>
                <button type="button" id="reset-menu-filter" class="btn btn--outline">Tampilkan Semua Menu</button>
            </div>
        </div>

        {{-- Panel Keranjang & Checkout --}}
        <aside id="keranjang-section" class="cart-panel" aria-label="Keranjang dan checkout">
            <div class="ws-card__head">
                <div>
                    <p class="ws-eyebrow">Ringkasan Pesanan</p>
                    <h2 class="ws-card__title">Keranjang Anda</h2>
                </div>
                <span class="badge badge--corten ws-mono">{{ $totalItems }} item</span>
            </div>

            @if (empty($cart))
                <div class="empty-state" style="padding: var(--sp-6) var(--sp-3);">
                    <p class="empty-state__title" style="font-size: 1.05rem;">Keranjang Masih Kosong</p>
                    <p class="empty-state__text" style="margin-bottom: 0;">Pilih kopi atau makanan dari daftar menu, atur catatan, lalu tambahkan ke keranjang.</p>
                </div>
            @else
                <ul class="cart-list">
                    @foreach ($cart as $item)
                        <li class="cart-item">
                            <div class="cart-item__top">
                                <span class="cart-item__name">{{ $item['nama_menu'] }}</span>
                                <span class="cart-item__sub">Rp {{ number_format($item['harga'] * $item['jumlah'], 0, ',', '.') }}</span>
                            </div>

                            <form method="POST" action="{{ route('pelanggan.order.cart.update', $meja->kode_qr) }}" class="cart-item__controls">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="menu_id" value="{{ $item['menu_id'] }}">
                                <label for="cart-qty-{{ $item['menu_id'] }}" class="sr-only">Jumlah {{ $item['nama_menu'] }}</label>
                                <input
                                    type="number"
                                    id="cart-qty-{{ $item['menu_id'] }}"
                                    name="jumlah"
                                    class="form-input ws-mono"
                                    style="width: 68px; min-height: 38px; padding: 6px 8px; text-align: center;"
                                    value="{{ $item['jumlah'] }}"
                                    min="0"
                                    max="50"
                                    required
                                >
                                <label for="cart-note-{{ $item['menu_id'] }}" class="sr-only">Catatan {{ $item['nama_menu'] }}</label>
                                <input
                                    type="text"
                                    id="cart-note-{{ $item['menu_id'] }}"
                                    name="catatan_item"
                                    class="form-input"
                                    style="flex: 1; min-width: 120px; min-height: 38px; padding: 6px 10px; font-size: 0.82rem;"
                                    value="{{ $item['catatan_item'] }}"
                                    placeholder="Catatan item"
                                    maxlength="150"
                                >
                                <button type="submit" class="btn btn--ghost btn--sm">Simpan</button>
                            </form>

                            <div style="margin-top: 6px; display: flex; justify-content: space-between; align-items: center;">
                                <span class="ws-mono" style="font-size: 0.76rem; color: var(--color-smoke);">
                                    @ Rp {{ number_format($item['harga'], 0, ',', '.') }}
                                </span>
                                <form method="POST" action="{{ route('pelanggan.order.cart.remove', [$meja->kode_qr, $item['menu_id']]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn--danger btn--sm" style="min-height: 30px; padding: 3px 10px;">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>

                <div class="cart-total-row">
                    <span>Total Tagihan</span>
                    <span class="cart-total-row__val">Rp {{ number_format($totalTagihan, 0, ',', '.') }}</span>
                </div>

                <div class="pay-notice" role="note">
                    <strong>Catatan Pembayaran: Bayar di Kasir</strong>
                    Setelah checkout, tunjukkan QR atau sebutkan kode pesanan Anda ke kasir untuk pembayaran Tunai atau QRIS Statis.
                </div>

                <form method="POST" action="{{ route('pelanggan.order.checkout', $meja->kode_qr) }}">
                    @csrf
                    <div class="form-group">
                        <label for="nama_pelanggan" class="form-label">Nama Pemesan <span class="req">*</span></label>
                        <input
                            type="text"
                            id="nama_pelanggan"
                            name="nama_pelanggan"
                            class="form-input"
                            value="{{ old('nama_pelanggan') }}"
                            placeholder="Nama yang akan dipanggil saat siap"
                            required
                            maxlength="100"
                        >
                        @error('nama_pelanggan')
                            <span class="form-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="catatan" class="form-label">Catatan Tambahan Pesanan (Opsional)</label>
                        <textarea
                            id="catatan"
                            name="catatan"
                            class="form-textarea"
                            rows="2"
                            placeholder="Misal: minum keluar duluan, atau catatan umum untuk dapur"
                        >{{ old('catatan') }}</textarea>
                    </div>

                    <button type="submit" class="btn btn--primary btn--full btn--lg">
                        Checkout &amp; Buat Kode Pesanan
                    </button>
                </form>
            @endif
        </aside>
    </main>

    {{-- Floating Mobile Cart Bar --}}
    @if ($totalItems > 0)
        <div class="mobile-cart-bar" role="region" aria-label="Ringkasan keranjang cepat">
            <div>
                <div style="font-size: 0.74rem; opacity: 0.85;">{{ $totalItems }} item di keranjang</div>
                <div class="ws-mono" style="font-weight: 600; font-size: 1rem;">Rp {{ number_format($totalTagihan, 0, ',', '.') }}</div>
            </div>
            <a href="#keranjang-section" class="btn btn--primary btn--sm">Ke Keranjang</a>
        </div>
    @endif

    <script>
        // Sinkronisasi input nama pemesan di kartu meja atas <-> form checkout
        const quickName = document.getElementById('quick_nama_pemesan');
        const checkoutName = document.getElementById('nama_pelanggan');
        const storageKey = 'warkop_guest_name_{{ $meja->kode_qr }}';

        const savedName = sessionStorage.getItem(storageKey);
        if (savedName) {
            if (quickName && !quickName.value) quickName.value = savedName;
            if (checkoutName && !checkoutName.value) checkoutName.value = savedName;
        }
        if (quickName) {
            quickName.addEventListener('input', () => {
                sessionStorage.setItem(storageKey, quickName.value);
                if (checkoutName) checkoutName.value = quickName.value;
            });
        }
        if (checkoutName) {
            checkoutName.addEventListener('input', () => {
                sessionStorage.setItem(storageKey, checkoutName.value);
                if (quickName) quickName.value = checkoutName.value;
            });
        }

        // Stepper +/- jumlah item
        document.querySelectorAll('.stepper__btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                const input = document.getElementById(btn.dataset.input);
                if (!input) return;
                const step = parseInt(btn.dataset.step, 10);
                const next = Math.min(50, Math.max(1, (parseInt(input.value, 10) || 1) + step));
                input.value = next;
            });
        });

        // Quick-note chips (Panas/Dingin/Tidak Pedas/Sedang/Pedas)
        document.querySelectorAll('.note-chip').forEach((chip) => {
            chip.addEventListener('click', () => {
                const isPressed = chip.getAttribute('aria-pressed') === 'true';
                chip.setAttribute('aria-pressed', String(!isPressed));
                const target = document.getElementById(chip.dataset.target);
                if (!target) return;

                const group = chip.closest('.note-chips');
                const selected = Array.from(group.querySelectorAll('.note-chip[aria-pressed="true"]'))
                    .map((el) => el.dataset.value);
                const knownValues = Array.from(group.querySelectorAll('.note-chip'))
                    .map((el) => el.dataset.value);

                const manualParts = target.value
                    .split(',')
                    .map((s) => s.trim())
                    .filter((s) => s !== '' && !knownValues.includes(s));

                target.value = [...selected, ...manualParts].join(', ');
            });
        });

        // Filter kategori & pencarian menu
        const searchInput = document.getElementById('menu-search');
        const catButtons = document.querySelectorAll('.cat-chip');
        const sections = document.querySelectorAll('.menu-category');
        const noMatchBox = document.getElementById('menu-no-match');
        const resetFilterBtn = document.getElementById('reset-menu-filter');
        let activeCat = 'all';

        function applyMenuFilter() {
            const q = (searchInput.value || '').trim().toLowerCase();
            let visibleCount = 0;

            sections.forEach((sec) => {
                const matchCat = activeCat === 'all' || sec.dataset.category === activeCat;
                let secVisible = 0;

                sec.querySelectorAll('.menu-card').forEach((card) => {
                    const matchText = q === '' || (card.dataset.menuName || '').includes(q);
                    const show = matchCat && matchText;
                    card.hidden = !show;
                    if (show) {
                        secVisible++;
                        visibleCount++;
                    }
                });

                sec.hidden = secVisible === 0;
            });

            if (noMatchBox) {
                noMatchBox.hidden = visibleCount > 0;
            }
        }

        catButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                activeCat = btn.dataset.cat;
                catButtons.forEach((b) => b.setAttribute('aria-pressed', String(b === btn)));
                applyMenuFilter();
            });
        });
        if (searchInput) searchInput.addEventListener('input', applyMenuFilter);
        if (resetFilterBtn) {
            resetFilterBtn.addEventListener('click', () => {
                activeCat = 'all';
                searchInput.value = '';
                catButtons.forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.cat === 'all')));
                applyMenuFilter();
            });
        }
    </script>
</body>
</html>
