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
        $cartCollection = collect($cart);
        $totalItems = $cartCollection->sum('jumlah');
        $hasInitialState = $totalItems > 0 || session('success') || $errors->any() || old('nama_pelanggan');
        $promoAktifList = $promoAktifList ?? collect();
    @endphp

    <a href="#daftar-menu" class="skip-link">Langsung ke daftar menu</a>

    {{-- =====================================================================
         SCREEN 1B: SELAMAT DATANG (ONBOARDING MEJA & NAMA PEMESAN)
         ===================================================================== --}}
    <section id="welcome-screen" class="ws-welcome" @if($hasInitialState) hidden @endif aria-label="Selamat datang di Warkop Soeharto">
        <header class="ws-welcome__topbar">
            <div class="ws-welcome__brand">
                <span class="ws-welcome__badge">W</span>
                <span class="ws-welcome__brand-text">Warkop Soeharto</span>
            </div>
            <a href="{{ route('antrean.tv', ['cabangId' => $meja->cabang_id]) }}" class="ws-welcome__tv-link">
                Layar Antrean
            </a>
        </header>

        <div class="ws-welcome__body">
            <div class="ws-welcome__emblem" aria-hidden="true">
                <svg viewBox="0 0 120 120" width="118" height="118" fill="none">
                    <circle cx="60" cy="60" r="56" fill="#F7F4EC" stroke="#8C1D18" stroke-width="3"/>
                    <circle cx="60" cy="60" r="49" stroke="#8C1D18" stroke-width="1" stroke-dasharray="3 2"/>
                    <path d="M36 56h16v14a8 8 0 0 1-8 8h0a8 8 0 0 1-8-8V56Z" stroke="#8C1D18" stroke-width="2.4" fill="#FFFFFF"/>
                    <path d="M52 59h4a4 4 0 0 1 0 8h-4" stroke="#8C1D18" stroke-width="2.2"/>
                    <path d="M68 56h16v14a8 8 0 0 1-8 8h0a8 8 0 0 1-8-8V56Z" stroke="#8C1D18" stroke-width="2.4" fill="#FFFFFF"/>
                    <path d="M68 59h-4a4 4 0 0 0 0 8h4" stroke="#8C1D18" stroke-width="2.2"/>
                    <path d="M42 46c0-4 4-5 4-9M76 46c0-4 4-5 4-9" stroke="#8C1D18" stroke-width="2" stroke-linecap="round"/>
                    <text x="60" y="29" text-anchor="middle" fill="#8C1D18" font-size="10" font-weight="900" letter-spacing="1.5">WARKOP</text>
                    <text x="60" y="96" text-anchor="middle" fill="#8C1D18" font-size="9.5" font-weight="900" letter-spacing="1.2">SOEHARTO</text>
                </svg>
            </div>

            <h1 class="ws-welcome__title">Selamat datang</h1>
            <p class="ws-welcome__subtitle">
                Pesan langsung dari meja kamu. Pilih menu, lalu bayar lewat QRIS di HP atau Cash di kasir.
            </p>

            <div class="ws-welcome__table-box">
                <span class="ws-welcome__table-label">Nomor meja</span>
                <strong class="ws-welcome__table-num">Meja {{ $meja->nomor_meja }}</strong>
                <span class="ws-welcome__table-area">{{ ucfirst($meja->area) }} &middot; {{ $meja->cabang->nama_cabang }}</span>
            </div>

            <div class="ws-welcome__field">
                <label for="quick_nama_pemesan" class="ws-welcome__label">Nama pemesan</label>
                <input
                    type="text"
                    id="quick_nama_pemesan"
                    class="ws-welcome__input"
                    value="{{ old('nama_pelanggan') }}"
                    placeholder="Masukkan nama kamu..."
                    maxlength="100"
                    autocomplete="name"
                >
                <p id="welcome-name-hint" class="ws-welcome__hint" hidden>Isi nama pemesan terlebih dahulu untuk panggilan pesanan.</p>
            </div>
        </div>

        <footer class="ws-welcome__footer">
            <button type="button" id="btn-start-order" class="ws-btn-primary ws-btn-primary--full">
                Mulai pesan
            </button>
            <p class="ws-welcome__note">Pesanan masuk ke dapur setelah pembayaran terverifikasi.</p>
        </footer>
    </section>

    {{-- =====================================================================
         SCREEN 2: MENU & KERANJANG RESPONSIF (HP, TABLET & DESKTOP)
         ===================================================================== --}}
    <div id="menu-screen" class="ws-app-shell" @if(!$hasInitialState) hidden @endif>
        {{-- Top Bar Menu --}}
        <header class="ws-menu-header">
            <div class="ws-menu-header__inner">
                <div class="ws-menu-header__left">
                    <h1 class="ws-menu-header__title">Menu</h1>
                    <button type="button" id="btn-edit-guest" class="ws-guest-pill" title="Ubah nama pemesan">
                        <span id="header-guest-name">{{ old('nama_pelanggan') ?: 'Tamu' }}</span>
                    </button>
                </div>

                <div class="ws-menu-header__right">
                    <a href="{{ route('antrean.tv', ['cabangId' => $meja->cabang_id]) }}" class="ws-tv-mini-btn">
                        Antrean
                    </a>
                    <span class="ws-table-badge">Meja {{ $meja->nomor_meja }}</span>
                </div>
            </div>

            {{-- Strip Filter Kategori --}}
            <div class="ws-cat-bar">
                <div class="ws-cat-bar__inner" role="group" aria-label="Filter kategori menu">
                    <button type="button" class="cat-chip" data-cat="all" aria-pressed="true">Semua</button>
                    @foreach ($kategoriList as $kategori)
                        @if ($kategori->menu->isNotEmpty())
                            <button type="button" class="cat-chip" data-cat="cat-{{ $kategori->id }}" aria-pressed="false">
                                {{ $kategori->nama_kategori }}
                                @if (strtolower($kategori->nama_kategori) === 'paket')
                                    <span class="badge-paket">Paket Bundling</span>
                                @endif
                            </button>
                        @endif
                    @endforeach
                </div>
            </div>
        </header>

        <main class="ws-main-layout">
            {{-- Kolom Kiri: Pencarian & Daftar Menu --}}
            <div id="daftar-menu" class="ws-menu-column">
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

                {{-- Pencarian Menu --}}
                <div class="ws-search-wrap">
                    <label for="menu-search" class="sr-only">Cari nama menu</label>
                    <input
                        type="search"
                        id="menu-search"
                        class="ws-search-input"
                        placeholder="Cari menu kopi, teh, makanan, snack, atau paket..."
                    >
                </div>

                {{-- Banner Informasi Promo Berlaku Saat Ini --}}
                @if ($promoAktifList->isNotEmpty())
                    <div class="promo-banner-strip" role="region" aria-label="Promo berlaku saat ini">
                        <div class="promo-banner-strip__title">Promo Berlaku Saat Ini</div>
                        <div class="promo-banner-strip__list">
                            @foreach ($promoAktifList as $promo)
                                <span class="promo-pill">
                                    <strong>{{ $promo->nama_promo }}</strong>
                                    ({{ $promo->tipe_diskon === 'persen' ? rtrim(rtrim(number_format($promo->nilai_diskon, 2, '.', ''), '0'), '.') . '%' : 'Rp' . number_format($promo->nilai_diskon, 0, ',', '.') }})
                                    @if ($promo->jenis_promo === 'pelajar' && $promo->jam_mulai && $promo->jam_selesai)
                                        &middot; {{ substr($promo->jam_mulai, 0, 5) }}–{{ substr($promo->jam_selesai, 0, 5) }}
                                    @endif
                                </span>
                            @endforeach
                        </div>
                        <small class="promo-banner-strip__note">
                            Klaim promo (termasuk Promo Pelajar dengan menunjukkan kartu pelajar aktif) diverifikasi saat pembayaran di kasir.
                        </small>
                    </div>
                @endif

                {{-- Daftar Menu Per Kategori --}}
                @php $adaMenu = false; @endphp
                @foreach ($kategoriList as $kategori)
                    @if ($kategori->menu->isNotEmpty())
                        @php
                            $adaMenu = true;
                            $katLower = strtolower($kategori->nama_kategori);
                            $isPaket = $katLower === 'paket';
                            $isKopiTurki = str_contains($katLower, 'turki');
                            $isMinuman = str_contains($katLower, 'minum') || str_contains($katLower, 'kopi') || str_contains($katLower, 'teh') || str_contains($katLower, 'drink');
                            $subInfo = $isKopiTurki
                                ? $kategori->menu->count() . ' menu · hanya panas'
                                : ($isPaket ? $kategori->menu->count() . ' paket hemat' : $kategori->menu->count() . ' menu');
                        @endphp
                        <section class="menu-category" data-category="cat-{{ $kategori->id }}">
                            <div class="menu-category__head">
                                <h2 class="menu-category__title">
                                    {{ $kategori->nama_kategori }}
                                    @if ($isPaket)
                                        <span class="badge-paket">Paket Bundling</span>
                                    @endif
                                </h2>
                                <span class="menu-category__count">{{ $subInfo }}</span>
                            </div>

                            <div class="menu-list">
                                @foreach ($kategori->menu as $menu)
                                    @php
                                        $hasPhoto = $menu->foto_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($menu->foto_path);
                                        $menuLower = strtolower($menu->nama_menu);
                                        $qtyInCart = $cartCollection->where('menu_id', $menu->id)->sum('jumlah');
                                        $firstCartItem = $cartCollection->firstWhere('menu_id', $menu->id);

                                        if ($isKopiTurki) {
                                            $variantOptions = ['Panas'];
                                        } elseif ($isMinuman) {
                                            $variantOptions = ['Panas', 'Es'];
                                        } else {
                                            $variantOptions = [];
                                        }

                                        $defaultVariant = '';
                                        if (!empty($variantOptions)) {
                                            if ($firstCartItem && in_array($firstCartItem['catatan_item'], $variantOptions, true)) {
                                                $defaultVariant = $firstCartItem['catatan_item'];
                                            } elseif (in_array('Es', $variantOptions, true) && (str_contains($menuLower, 'es ') || str_contains($menuLower, 'susu') || str_contains($menuLower, 'mineral') || str_contains($menuLower, 'jeruk') || str_contains($menuLower, 'lemon') || str_contains($menuLower, 'butter'))) {
                                                $defaultVariant = 'Es';
                                            } else {
                                                $defaultVariant = $variantOptions[0];
                                            }
                                        }
                                    @endphp

                                    <article
                                        @class(['menu-row', 'menu-row--soldout' => ! $menu->tersedia])
                                        data-menu-name="{{ strtolower($menu->nama_menu . ' ' . ($menu->deskripsi ?? '')) }}"
                                    >
                                        {{-- Thumbnail Foto Menu --}}
                                        <div class="menu-row__thumb">
                                            @if ($hasPhoto)
                                                <img
                                                    src="{{ asset('storage/' . $menu->foto_path) }}"
                                                    alt="{{ $menu->nama_menu }}"
                                                    width="76"
                                                    height="76"
                                                    loading="lazy"
                                                >
                                            @else
                                                <div class="menu-row__placeholder">Foto</div>
                                            @endif

                                            @if (! $menu->tersedia)
                                                <span class="menu-row__soldout-badge">Habis</span>
                                            @endif
                                        </div>

                                        {{-- Info Menu: Nama, Deskripsi, Chip Panas/Es, Harga --}}
                                        <div class="menu-row__info">
                                            <h3 class="menu-row__name">{{ $menu->nama_menu }}</h3>

                                            @if ($menu->deskripsi)
                                                <p class="menu-row__desc">{{ $menu->deskripsi }}</p>
                                            @endif

                                            @if (!empty($variantOptions) && $menu->tersedia)
                                                <div class="variant-pills" role="group" aria-label="Pilih penyajian {{ $menu->nama_menu }}">
                                                    @foreach ($variantOptions as $opt)
                                                        <button
                                                            type="button"
                                                            class="variant-pill"
                                                            data-target-input="note-hidden-{{ $menu->id }}"
                                                            data-value="{{ $opt }}"
                                                            aria-pressed="{{ $defaultVariant === $opt ? 'true' : 'false' }}"
                                                        >
                                                            {{ $opt }}
                                                        </button>
                                                    @endforeach
                                                </div>
                                            @endif

                                            <div class="menu-row__price">
                                                Rp{{ number_format($menu->harga, 0, ',', '.') }}
                                            </div>
                                        </div>

                                        {{-- Aksi Kanan: Tombol (+) atau Stepper (- qty +) --}}
                                        <div class="menu-row__action">
                                            @if (! $menu->tersedia)
                                                <span class="menu-row__habis-text">Habis</span>
                                            @elseif ($qtyInCart > 0 && $firstCartItem)
                                                <div class="qty-pill" aria-label="Atur jumlah {{ $menu->nama_menu }}">
                                                    {{-- Kurangi 1 / Hapus jika 0 --}}
                                                    <form method="POST" action="{{ route('pelanggan.order.cart.update', $meja->kode_qr) }}">
                                                        @csrf
                                                        @method('PATCH')
                                                        <input type="hidden" name="menu_id" value="{{ $menu->id }}">
                                                        <input type="hidden" name="jumlah" value="{{ max(0, $qtyInCart - 1) }}">
                                                        <input type="hidden" name="catatan_item" value="{{ $firstCartItem['catatan_item'] }}">
                                                        <button type="submit" class="qty-pill__btn qty-pill__btn--minus" aria-label="Kurangi {{ $menu->nama_menu }}">
                                                            &minus;
                                                        </button>
                                                    </form>

                                                    <span class="qty-pill__num">{{ $qtyInCart }}</span>

                                                    {{-- Tambah 1 --}}
                                                    <form method="POST" action="{{ route('pelanggan.order.cart.add', $meja->kode_qr) }}">
                                                        @csrf
                                                        <input type="hidden" name="menu_id" value="{{ $menu->id }}">
                                                        <input type="hidden" name="jumlah" value="1">
                                                        <input type="hidden" id="note-hidden-{{ $menu->id }}" name="catatan_item" value="{{ $defaultVariant }}">
                                                        <button type="submit" class="qty-pill__btn qty-pill__btn--plus" aria-label="Tambah {{ $menu->nama_menu }}">
                                                            +
                                                        </button>
                                                    </form>
                                                </div>
                                            @else
                                                <form method="POST" action="{{ route('pelanggan.order.cart.add', $meja->kode_qr) }}">
                                                    @csrf
                                                    <input type="hidden" name="menu_id" value="{{ $menu->id }}">
                                                    <input type="hidden" name="jumlah" value="1">
                                                    <input type="hidden" id="note-hidden-{{ $menu->id }}" name="catatan_item" value="{{ $defaultVariant }}">
                                                    <button type="submit" class="btn-add-circle" aria-label="Tambah {{ $menu->nama_menu }} ke keranjang">
                                                        +
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </article>
                                @endforeach
                            </div>
                        </section>
                    @endif
                @endforeach

                @if (! $adaMenu)
                    <div class="ws-empty-box">
                        <h2>Menu Belum Tersedia</h2>
                        <p>Saat ini belum ada menu aktif yang ditampilkan. Silakan konfirmasi ke kasir.</p>
                    </div>
                @endif

                <div id="menu-no-match" class="ws-empty-box" hidden>
                    <h2>Menu Tidak Ditemukan</h2>
                    <p>Tidak ada menu yang cocok dengan pencarian Anda.</p>
                    <button type="button" id="reset-menu-filter" class="ws-btn-outline">Tampilkan Semua Menu</button>
                </div>
            </div>

            {{-- Kolom Kanan (Desktop Sidebar) / Drawer Bottom-Sheet (Mobile & Tablet) --}}
            <div id="cart-backdrop" class="ws-cart-backdrop" hidden></div>
            <aside id="keranjang-section" class="cart-drawer" aria-label="Keranjang dan checkout">
                <div class="cart-drawer__head">
                    <div>
                        <span class="cart-drawer__eyebrow">Meja {{ $meja->nomor_meja }} &middot; {{ ucfirst($meja->area) }}</span>
                        <h2 class="cart-drawer__title">Keranjang Pesanan ({{ $totalItems }})</h2>
                    </div>
                    <button type="button" id="btn-close-cart" class="cart-drawer__close" aria-label="Tutup keranjang">&times;</button>
                </div>

                @if (empty($cart))
                    <div class="cart-drawer__empty">
                        <p><strong>Keranjang masih kosong</strong></p>
                        <p>Tekan tombol <strong>+</strong> pada menu yang ingin kamu pesan.</p>
                    </div>
                @else
                    <ul class="cart-list">
                        @foreach ($cart as $item)
                            <li class="cart-item">
                                <div class="cart-item__top">
                                    <div>
                                        <div class="cart-item__name">{{ $item['nama_menu'] }}</div>
                                        <div class="cart-item__unit">@ Rp{{ number_format($item['harga'], 0, ',', '.') }}</div>
                                    </div>
                                    <span class="cart-item__sub">Rp{{ number_format($item['harga'] * $item['jumlah'], 0, ',', '.') }}</span>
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
                                        class="cart-item__qty-input"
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
                                        class="cart-item__note-input"
                                        value="{{ $item['catatan_item'] }}"
                                        placeholder="Catatan (Panas/Es/Pedas...)"
                                        maxlength="150"
                                    >
                                    <button type="submit" class="cart-item__save-btn">Simpan</button>
                                </form>

                                <div class="cart-item__footer">
                                    <form method="POST" action="{{ route('pelanggan.order.cart.remove', [$meja->kode_qr, $item['menu_id']]) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="cart-item__del-btn">Hapus item</button>
                                    </form>
                                </div>
                            </li>
                        @endforeach
                    </ul>

                    <div class="cart-total-row">
                        <span>Total Tagihan</span>
                        <strong>Rp{{ number_format($totalTagihan, 0, ',', '.') }}</strong>
                    </div>

                    <div class="pay-notice" role="note">
                        <strong>Bayar di Kasir (Tunai / QRIS Statis)</strong>
                        Setelah checkout, tunjukkan QR atau kode antrean ke kasir untuk verifikasi pembayaran.
                        @if ($promoAktifList->isNotEmpty())
                            <br><span>Punya <strong>Promo Pelajar</strong> atau promo aktif? Tunjukkan kartu pelajar / sebutkan promo ke kasir untuk potongan diskon.</span>
                        @endif
                    </div>

                    <form method="POST" action="{{ route('pelanggan.order.checkout', $meja->kode_qr) }}" class="checkout-form">
                        @csrf
                        <div class="form-group">
                            <label for="nama_pelanggan" class="form-label">Nama Pemesan <span class="req">*</span></label>
                            <input
                                type="text"
                                id="nama_pelanggan"
                                name="nama_pelanggan"
                                class="form-input"
                                value="{{ old('nama_pelanggan') }}"
                                placeholder="Nama yang akan dipanggil"
                                required
                                maxlength="100"
                            >
                            @error('nama_pelanggan')
                                <span class="form-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label for="catatan" class="form-label">Catatan Pesanan (Opsional)</label>
                            <textarea
                                id="catatan"
                                name="catatan"
                                class="form-textarea"
                                rows="2"
                                placeholder="Misal: minuman diantar duluan"
                            >{{ old('catatan') }}</textarea>
                        </div>

                        <button type="submit" class="ws-btn-primary ws-btn-primary--full">
                            Checkout &amp; Buat Kode Pesanan
                        </button>
                    </form>
                @endif
            </aside>
        </main>

        {{-- Bottom Sticky Bar: "Lihat keranjang (3)   Rp44.000" --}}
        <div class="ws-bottom-cart-bar">
            <button type="button" id="btn-open-cart" class="ws-bottom-cart-btn">
                <span>Lihat keranjang ({{ $totalItems }})</span>
                <span>Rp{{ number_format($totalTagihan, 0, ',', '.') }}</span>
            </button>
        </div>
    </div>

    <script>
        const welcomeScreen = document.getElementById('welcome-screen');
        const menuScreen = document.getElementById('menu-screen');
        const quickName = document.getElementById('quick_nama_pemesan');
        const checkoutName = document.getElementById('nama_pelanggan');
        const headerGuestName = document.getElementById('header-guest-name');
        const btnStartOrder = document.getElementById('btn-start-order');
        const btnEditGuest = document.getElementById('btn-edit-guest');
        const welcomeHint = document.getElementById('welcome-name-hint');
        const storageKey = 'warkop_guest_name_{{ $meja->kode_qr }}';
        const hasInitialState = '{{ $hasInitialState ? "1" : "0" }}' === '1';

        function syncGuestName(val) {
            const clean = (val || '').trim();
            if (clean) {
                sessionStorage.setItem(storageKey, clean);
            }
            if (quickName && quickName.value !== val) quickName.value = val;
            if (checkoutName) checkoutName.value = val;
            if (headerGuestName) headerGuestName.textContent = clean || 'Tamu';
        }

        const savedName = sessionStorage.getItem(storageKey);
        if (savedName) {
            syncGuestName(savedName);
            if (welcomeScreen && menuScreen) {
                welcomeScreen.hidden = true;
                menuScreen.hidden = false;
            }
        } else if (hasInitialState && welcomeScreen && menuScreen) {
            welcomeScreen.hidden = true;
            menuScreen.hidden = false;
        }

        if (quickName) {
            quickName.addEventListener('input', () => {
                if (welcomeHint) welcomeHint.hidden = true;
                syncGuestName(quickName.value);
            });
            quickName.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    if (btnStartOrder) btnStartOrder.click();
                }
            });
        }

        if (checkoutName) {
            checkoutName.addEventListener('input', () => syncGuestName(checkoutName.value));
        }

        if (btnStartOrder) {
            btnStartOrder.addEventListener('click', () => {
                const nameVal = (quickName ? quickName.value : '').trim();
                if (!nameVal) {
                    if (welcomeHint) welcomeHint.hidden = false;
                    if (quickName) quickName.focus();
                    return;
                }
                syncGuestName(nameVal);
                welcomeScreen.hidden = true;
                menuScreen.hidden = false;
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
        }

        if (btnEditGuest) {
            btnEditGuest.addEventListener('click', () => {
                menuScreen.hidden = true;
                welcomeScreen.hidden = false;
                if (quickName) quickName.focus();
            });
        }

        // Toggle Chip Varian Panas / Es pada tiap item menu
        document.querySelectorAll('.variant-pill').forEach((pill) => {
            pill.addEventListener('click', () => {
                const group = pill.closest('.variant-pills');
                group.querySelectorAll('.variant-pill').forEach((p) => p.setAttribute('aria-pressed', 'false'));
                pill.setAttribute('aria-pressed', 'true');

                const targetInput = document.getElementById(pill.dataset.targetInput);
                if (targetInput) {
                    targetInput.value = pill.dataset.value;
                }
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
            const q = (searchInput ? searchInput.value : '').trim().toLowerCase();
            let visibleCount = 0;

            sections.forEach((sec) => {
                const matchCat = activeCat === 'all' || sec.dataset.category === activeCat;
                let secVisible = 0;

                sec.querySelectorAll('.menu-row').forEach((row) => {
                    const matchText = q === '' || (row.dataset.menuName || '').includes(q);
                    const show = matchCat && matchText;
                    row.hidden = !show;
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
                if (searchInput) searchInput.value = '';
                catButtons.forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.cat === 'all')));
                applyMenuFilter();
            });
        }

        // Drawer Keranjang di HP & Tablet
        const btnOpenCart = document.getElementById('btn-open-cart');
        const btnCloseCart = document.getElementById('btn-close-cart');
        const cartDrawer = document.getElementById('keranjang-section');
        const cartBackdrop = document.getElementById('cart-backdrop');

        function openCartDrawer() {
            if (!cartDrawer) return;
            cartDrawer.classList.add('is-open');
            if (cartBackdrop) cartBackdrop.hidden = false;
            document.body.style.overflow = 'hidden';
        }

        function closeCartDrawer() {
            if (!cartDrawer) return;
            cartDrawer.classList.remove('is-open');
            if (cartBackdrop) cartBackdrop.hidden = true;
            document.body.style.overflow = '';
        }

        if (btnOpenCart) btnOpenCart.addEventListener('click', openCartDrawer);
        if (btnCloseCart) btnCloseCart.addEventListener('click', closeCartDrawer);
        if (cartBackdrop) cartBackdrop.addEventListener('click', closeCartDrawer);
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && cartDrawer && cartDrawer.classList.contains('is-open')) {
                closeCartDrawer();
            }
        });
    </script>
</body>
</html>