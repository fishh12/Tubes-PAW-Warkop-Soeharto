<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk Staf &amp; Admin | Warkop Soeharto</title>
    @include('partials.design-head')
    @include('partials.design-head')
<link rel="stylesheet" href="{{ asset('css/admin-web.css') }}">
</head>
<body>
    <a href="#login-main" class="skip-link">Langsung ke formulir masuk</a>

    <div class="auth-split">
        <aside class="auth-brand" aria-label="Identitas Warkop Soeharto">
            <div>
                <p class="ws-eyebrow" style="color: var(--color-sandstone);">Portal Operasional Internal</p>
                <h1 class="auth-brand__wordmark">warkop soeharto</h1>
                <p class="auth-brand__tagline">
                    Kelola verifikasi pembayaran kasir, antrean racik dapur secara langsung, inventori bahan baku, dan laporan harian cabang dalam satu tempat.
                </p>
            </div>

            {{-- Continuous-line coffee illustration (Monte identity motif: Bordeaux stroke on Corten) --}}
            <svg class="auth-brand__art" viewBox="0 0 240 160" width="240" height="160" fill="none" aria-hidden="true">
                <path d="M46 72 C46 118, 68 134, 108 134 C148 134, 170 118, 170 72 Z" stroke="#5f1d1a" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M170 84 C194 84, 198 112, 168 118" stroke="#5f1d1a" stroke-width="3" stroke-linecap="round"/>
                <path d="M32 142 L184 142" stroke="#5f1d1a" stroke-width="3" stroke-linecap="round"/>
                <path d="M84 56 C78 44, 92 34, 86 20" stroke="#5f1d1a" stroke-width="2.5" stroke-linecap="round"/>
                <path d="M108 52 C102 38, 118 28, 112 14" stroke="#5f1d1a" stroke-width="2.5" stroke-linecap="round"/>
                <path d="M132 56 C126 44, 140 34, 134 22" stroke="#5f1d1a" stroke-width="2.5" stroke-linecap="round"/>
            </svg>

            <div class="auth-brand__meta">
                Self-Service Cafe Platform &middot; Kasir &middot; Dapur &middot; Owner
            </div>
        </aside>

        <main id="login-main" class="auth-panel">
            <div class="auth-box">
                <p class="ws-eyebrow">Akses Peran Staf</p>
                <h2 class="ws-display-title" style="font-size: 1.75rem; margin-bottom: 6px;">Masuk ke Sistem</h2>
                <p style="margin: 0; font-size: 0.88rem; color: var(--color-smoke);">
                    Pilih peran kerja Anda, lalu masukkan ID staf dan kata sandi yang diatur oleh admin.
                </p>

                <div class="role-tabs" role="group" aria-label="Pilih peran login">
                    <button type="button" class="role-tab" data-role="kasir" aria-pressed="true">Kasir</button>
                    <button type="button" class="role-tab" data-role="dapur" aria-pressed="false">Dapur</button>
                    <button type="button" class="role-tab" data-role="owner" aria-pressed="false">Admin / Owner</button>
                </div>

                @if ($errors->any())
                    <div class="alert alert--err" role="alert" tabindex="-1">
                        <strong>Gagal masuk.</strong> {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login.post') }}" novalidate>
                    @csrf

                    <div class="form-group">
                        <label for="username" class="form-label" id="username-label">
                            ID Staf / Username Kasir <span class="req">*</span>
                        </label>
                        <input
                            type="text"
                            id="username"
                            name="username"
                            class="form-input"
                            value="{{ old('username') }}"
                            placeholder="Masukkan ID staf Anda"
                            autocomplete="username"
                            required
                            autofocus
                            @error('username') aria-invalid="true" aria-describedby="username-error" @enderror
                        >
                        <span class="form-help" id="role-hint">Gunakan ID staf kasir yang didaftarkan oleh admin cabang.</span>
                        @error('username')
                            <span id="username-error" class="form-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="password" class="form-label">
                            Kata Sandi <span class="req">*</span>
                        </label>
                        <div class="password-wrap">
                            <input
                                type="password"
                                id="password"
                                name="password"
                                class="form-input"
                                placeholder="Masukkan kata sandi"
                                autocomplete="current-password"
                                required
                                @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                            >
                            <button type="button" id="toggle-password" class="password-toggle" aria-pressed="false" aria-label="Tampilkan kata sandi">
                                Lihat
                            </button>
                        </div>
                        @error('password')
                            <span id="password-error" class="form-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div id="admin-auth-note" class="alert alert--warn" hidden style="margin-top: 12px; font-size: 0.82rem;">
                        Masuk admin saat ini menggunakan akun Owner terdaftar (username dan kata sandi). Opsi masuk Google/Gmail dan reset kata sandi mandiri belum aktif di server ini; hubungi pengelola sistem jika lupa kata sandi.
                    </div>

                    <button type="submit" id="submit-btn" class="btn btn--primary btn--full btn--lg" style="margin-top: 8px;">
                        Masuk sebagai Kasir
                    </button>
                </form>

                <p style="margin: 18px 0 0; font-size: 0.8rem; color: var(--color-smoke); text-align: center;">
                    Sistem otomatis mengarahkan Anda ke panel sesuai peran akun yang terdaftar.
                </p>
            </div>
        </main>
    </div>

    <script>
        const roleCopy = {
            kasir: {
                label: 'ID Staf / Username Kasir',
                hint: 'Gunakan ID staf kasir yang didaftarkan oleh admin cabang.',
                cta: 'Masuk sebagai Kasir',
                showAdminNote: false
            },
            dapur: {
                label: 'ID Staf / Username Dapur',
                hint: 'Gunakan ID staf dapur atau barista untuk membuka layar antrean racik.',
                cta: 'Masuk sebagai Dapur',
                showAdminNote: false
            },
            owner: {
                label: 'Username Admin / Owner',
                hint: 'Masuk ke dashboard laporan, kelola menu, inventori, meja QR, dan akun staf.',
                cta: 'Masuk sebagai Admin / Owner',
                showAdminNote: true
            }
        };

        const roleTabs = document.querySelectorAll('.role-tab');
        const usernameLabel = document.getElementById('username-label');
        const roleHint = document.getElementById('role-hint');
        const submitBtn = document.getElementById('submit-btn');
        const adminNote = document.getElementById('admin-auth-note');

        roleTabs.forEach((tab) => {
            tab.addEventListener('click', () => {
                const role = tab.dataset.role;
                const cfg = roleCopy[role];
                roleTabs.forEach((btn) => btn.setAttribute('aria-pressed', String(btn === tab)));
                usernameLabel.innerHTML = cfg.label + ' <span class="req">*</span>';
                roleHint.textContent = cfg.hint;
                submitBtn.textContent = cfg.cta;
                adminNote.hidden = !cfg.showAdminNote;
            });
        });

        const pwInput = document.getElementById('password');
        const pwToggle = document.getElementById('toggle-password');
        pwToggle.addEventListener('click', () => {
            const isHidden = pwInput.type === 'password';
            pwInput.type = isHidden ? 'text' : 'password';
            pwToggle.textContent = isHidden ? 'Sembunyi' : 'Lihat';
            pwToggle.setAttribute('aria-pressed', String(isHidden));
            pwToggle.setAttribute('aria-label', isHidden ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        });
    </script>
</body>
</html>
