@extends('layouts.kasir')

@section('title', 'Verifikasi Pembayaran ' . $pesanan->no_pesanan)

@section('content')
@php
    $subtotalInt = (int) round((float) ($ringkasan->subtotal_tagihan ?? $ringkasan->total_tagihan));
    $totalTagihanInt = (int) round((float) $ringkasan->total_tagihan);
    $selectedMetode = old('metode', 'tunai');
    $selectedPromoId = (string) old('promo_id', $pesanan->promo_id ?? '');
    $promoAktifList = $promoAktifList ?? ($promoList ?? collect());
@endphp

<div style="margin-bottom: var(--sp-4);">
    <a href="{{ route('kasir.dashboard') }}" class="btn btn--ghost btn--sm">&larr; Kembali ke Dashboard POS</a>
</div>

<div class="pay-split">
    {{-- Kolom Kiri: Rincian Pesanan & Pembatalan --}}
    <div style="display: flex; flex-direction: column; gap: var(--sp-5);">
        <section class="ws-card">
            <div class="ws-card__head">
                <div>
                    <p class="ws-eyebrow">Rincian Tagihan Masuk</p>
                    <h1 class="ws-card__title">Antrean {{ $pesanan->no_antrean }} ({{ $pesanan->nama_pelanggan }})</h1>
                </div>
                <span class="badge badge--warn">Menunggu Bayar</span>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 10px; margin-bottom: var(--sp-4); font-size: 0.86rem;">
                <div>
                    <div class="ws-eyebrow">Kode Pesanan</div>
                    <strong class="ws-mono">{{ $pesanan->no_pesanan }}</strong>
                </div>
                <div>
                    <div class="ws-eyebrow">Asal &amp; Meja</div>
                    <strong>
                        {{ $pesanan->asal_pesanan === 'qr_meja' ? 'QR Meja' : 'Walk-in' }}
                        ({{ $ringkasan->nomor_meja ? 'Meja ' . $ringkasan->nomor_meja : 'Takeaway' }})
                    </strong>
                </div>
                <div>
                    <div class="ws-eyebrow">Catatan Umum</div>
                    <span>{{ $pesanan->catatan ?: '-' }}</span>
                </div>
            </div>

            <div class="table-wrap">
                <table class="ws-table">
                    <thead>
                        <tr>
                            <th>Menu</th>
                            <th>Qty</th>
                            <th>Harga</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($detailItems as $item)
                            <tr>
                                <td>
                                    <strong>{{ $item->menu->nama_menu }}</strong>
                                    @if ($item->catatan_item)
                                        <div style="font-size: 0.78rem; color: var(--color-corten-deep);">{{ $item->catatan_item }}</div>
                                    @endif
                                </td>
                                <td class="num">{{ $item->jumlah }}</td>
                                <td class="num">Rp {{ number_format($item->harga_satuan, 0, ',', '.') }}</td>
                                <td class="num">Rp {{ number_format($item->jumlah * $item->harga_satuan, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="3">Subtotal Pesanan</td>
                            <td class="num ws-mono">Rp {{ number_format($subtotalInt, 0, ',', '.') }}</td>
                        </tr>
                        <tr id="summary-diskon-row" @if(($ringkasan->diskon_nominal ?? 0) <= 0) hidden @endif>
                            <td colspan="3" style="color: var(--color-corten-deep);">
                                Diskon Promo (<span id="summary-promo-name">{{ $ringkasan->nama_promo ?? '-' }}</span>)
                            </td>
                            <td class="num ws-mono" style="color: var(--color-corten-deep);" id="summary-diskon-val">
                                - Rp {{ number_format((float) ($ringkasan->diskon_nominal ?? 0), 0, ',', '.') }}
                            </td>
                        </tr>
                        <tr>
                            <th colspan="3">Total Tagihan</th>
                            <th class="num ws-mono" id="summary-total-val">Rp {{ number_format($totalTagihanInt, 0, ',', '.') }}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>

        {{-- Pembatalan Pesanan --}}
        <section class="ws-card" style="border-color: var(--status-err-border);">
            <h2 class="ws-card__title" style="color: var(--status-err-ink); margin-bottom: 10px;">Batalkan Pesanan</h2>
            <p style="margin: 0 0 12px; font-size: 0.84rem; color: var(--color-smoke);">
                Gunakan hanya jika pelanggan membatalkan pesanan atau terjadi kesalahan input sebelum pembayaran diverifikasi.
            </p>
            <form method="POST" action="{{ route('kasir.pesanan.batal', $pesanan->id) }}" onsubmit="return confirm('Yakin ingin membatalkan pesanan ini?');">
                @csrf
                <div class="form-group">
                    <label for="alasan" class="form-label">Alasan Pembatalan <span class="req">*</span></label>
                    <input type="text" id="alasan" name="alasan" class="form-input" placeholder="Contoh: Pelanggan membatalkan pesanan" required maxlength="255">
                </div>
                <button type="submit" class="btn btn--danger">Batalkan Pesanan Ini</button>
            </form>
        </section>
    </div>

    {{-- Kolom Kanan: Form Verifikasi Pembayaran --}}
    <section class="ws-card">
        <div class="pay-total-banner">
            <div>
                <p class="ws-eyebrow" style="color: var(--color-sandstone);">Total Yang Harus Dibayar</p>
                <div style="font-size: 0.85rem;" id="banner-promo-hint">Verifikasi agar tiket masuk dapur</div>
            </div>
            <div class="pay-total-banner__val ws-mono" id="banner-total-val">Rp {{ number_format($totalTagihanInt, 0, ',', '.') }}</div>
        </div>

        @if (! $shiftAktif)
            <div class="alert alert--err" role="alert">
                <strong>Shift Kasir Belum Dibuka.</strong> Buka shift terlebih dahulu sebelum memproses pembayaran.
            </div>
            <a href="{{ route('shift.create') }}" class="btn btn--primary btn--full">Buka Shift Sekarang</a>
        @else
            <form method="POST" action="{{ route('kasir.pesanan.bayar.store', $pesanan->id) }}">
                @csrf
                <input type="hidden" id="metode" name="metode" value="{{ $selectedMetode }}">

                {{-- Pilihan Promo & Diskon --}}
                <div class="form-group">
                    <label for="promo_id" class="form-label">Terapkan Promo / Diskon (Opsional)</label>
                    <select id="promo_id" name="promo_id" class="form-select">
                        <option value="">Tanpa Promo (Harga Normal)</option>
                        @foreach ($promoAktifList as $promo)
                            @php
                                $labelPotongan = $promo->tipe_diskon === 'persen'
                                    ? rtrim(rtrim(number_format($promo->nilai_diskon, 2, '.', ''), '0'), '.') . '%'
                                    : 'Rp ' . number_format($promo->nilai_diskon, 0, ',', '.');
                                $labelJam = ($promo->jam_mulai && $promo->jam_selesai)
                                    ? ' • ' . substr($promo->jam_mulai, 0, 5) . '-' . substr($promo->jam_selesai, 0, 5)
                                    : '';
                            @endphp
                            <option
                                value="{{ $promo->id }}"
                                data-nama="{{ $promo->nama_promo }}"
                                data-tipe="{{ $promo->tipe_diskon }}"
                                data-nilai="{{ (float) $promo->nilai_diskon }}"
                                data-min="{{ (float) ($promo->minimal_belanja ?? 0) }}"
                                data-maks="{{ (float) ($promo->maksimal_diskon ?? 0) }}"
                                @selected($selectedPromoId === (string) $promo->id)
                            >
                                {{ $promo->nama_promo }} ({{ $labelPotongan }}{{ $labelJam }})
                            </option>
                        @endforeach
                    </select>
                    <span class="form-help" id="promo-status-help">
                        @if ($promoAktifList->isEmpty())
                            Tidak ada promo yang sedang aktif pada jam/tanggal ini.
                        @else
                            Pilih promo yang sesuai (mis. cek kartu pelajar/mahasiswa untuk Promo Pelajar).
                        @endif
                    </span>
                </div>

                <div class="form-group">
                    <span class="form-label">Pilih Metode Pembayaran <span class="req">*</span></span>
                    <div class="method-grid" role="group" aria-label="Pilih metode pembayaran">
                        <button type="button" class="method-choice" data-method="tunai" aria-pressed="{{ $selectedMetode === 'tunai' ? 'true' : 'false' }}">
                            Tunai (Cash)
                        </button>
                        <button type="button" class="method-choice" data-method="qris_statis" aria-pressed="{{ $selectedMetode === 'qris_statis' ? 'true' : 'false' }}">
                            QRIS Statis
                        </button>
                    </div>
                </div>

                {{-- Panel QRIS Statis --}}
                <div id="qris-section" @if($selectedMetode !== 'qris_statis') hidden @endif>
                    @if ($akunQrisList->isEmpty())
                        <div class="alert alert--warn">
                            Belum ada akun QRIS aktif di cabang ini. <a href="{{ route('kasir.akun-pembayaran.create') }}">Tambah Akun QRIS</a>.
                        </div>
                    @else
                        <div class="form-group">
                            <label for="akun_pembayaran_id" class="form-label">Akun Merchant QRIS <span class="req">*</span></label>
                            <select id="akun_pembayaran_id" name="akun_pembayaran_id" class="form-select">
                                <option value="">Pilih akun merchant QRIS</option>
                                @foreach ($akunQrisList as $akun)
                                    @php
                                        $imgUrl = ($akun->gambar_qris && \Illuminate\Support\Facades\Storage::disk('public')->exists($akun->gambar_qris))
                                            ? asset('storage/' . $akun->gambar_qris)
                                            : '';
                                    @endphp
                                    <option
                                        value="{{ $akun->id }}"
                                        data-img="{{ $imgUrl }}"
                                        data-merchant="{{ $akun->nama_merchant }}"
                                        @selected(old('akun_pembayaran_id', $akunQrisList->first()->id) == $akun->id)
                                    >
                                        {{ $akun->nama_merchant }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div id="qris-preview-card" class="qris-display-card">
                            <div class="ws-eyebrow">Tunjukkan ke Pelanggan untuk Scan</div>
                            <strong id="qris-merchant-name">{{ $akunQrisList->first()->nama_merchant }}</strong>
                            <img id="qris-preview-img" src="" alt="Kode QRIS Statis" width="210" height="210" hidden>
                        </div>
                    @endif
                </div>

                {{-- Nominal Pembayaran & Kembalian --}}
                <div class="form-group">
                    <label for="jumlah_bayar" class="form-label">Nominal Uang Diterima / Dibayar (Rp) <span class="req">*</span></label>
                    <input
                        type="number"
                        id="jumlah_bayar"
                        name="jumlah_bayar"
                        class="form-input ws-mono"
                        step="1"
                        min="{{ $totalTagihanInt }}"
                        value="{{ old('jumlah_bayar', $totalTagihanInt) }}"
                        required
                    >
                    <div id="quick-cash-box" class="quick-cash-row" @if($selectedMetode === 'qris_statis') hidden @endif>
                        <button type="button" class="btn btn--ghost btn--sm quick-cash" id="btn-uang-pas" data-amount="{{ $totalTagihanInt }}">Uang Pas</button>
                        <button type="button" class="btn btn--ghost btn--sm quick-cash" data-amount="20000">Rp 20.000</button>
                        <button type="button" class="btn btn--ghost btn--sm quick-cash" data-amount="50000">Rp 50.000</button>
                        <button type="button" class="btn btn--ghost btn--sm quick-cash" data-amount="100000">Rp 100.000</button>
                    </div>
                    <span class="form-help" id="bayar-help">
                        Untuk QRIS Statis, nominal harus sama persis dengan total tagihan (Rp {{ number_format($totalTagihanInt, 0, ',', '.') }}).
                    </span>
                </div>

                <div id="change-box" class="change-preview" @if($selectedMetode === 'qris_statis') hidden @endif>
                    <span>Kembalian Tunai</span>
                    <span id="change-val" class="ws-mono" style="font-size: 1.15rem;">Rp 0</span>
                </div>

                <div class="form-group">
                    <label for="referensi_pembayaran" class="form-label">Nomor Referensi / Bukti QRIS (Opsional)</label>
                    <input type="text" id="referensi_pembayaran" name="referensi_pembayaran" class="form-input ws-mono" value="{{ old('referensi_pembayaran') }}" maxlength="100" placeholder="Mis. RRN / ID transaksi e-Wallet">
                </div>

                <div class="form-group">
                    <label for="catatan" class="form-label">Catatan Pembayaran (Opsional)</label>
                    <input type="text" id="catatan" name="catatan" class="form-input" value="{{ old('catatan') }}" placeholder="Catatan tambahan kasir">
                </div>

                <button type="submit" class="btn btn--primary btn--full btn--lg">
                    Validasi Lunas &amp; Kirim ke Dapur
                </button>
            </form>
        @endif
    </section>
</div>
@endsection

@push('scripts')
<script>
    const subtotalAwal = Number('{{ $subtotalInt }}');
    let totalTagihan = Number('{{ $totalTagihanInt }}');

    const promoSelect = document.getElementById('promo_id');
    const promoStatusHelp = document.getElementById('promo-status-help');
    const summaryDiskonRow = document.getElementById('summary-diskon-row');
    const summaryPromoName = document.getElementById('summary-promo-name');
    const summaryDiskonVal = document.getElementById('summary-diskon-val');
    const summaryTotalVal = document.getElementById('summary-total-val');
    const bannerTotalVal = document.getElementById('banner-total-val');
    const bannerPromoHint = document.getElementById('banner-promo-hint');
    const btnUangPas = document.getElementById('btn-uang-pas');
    const bayarHelp = document.getElementById('bayar-help');

    const metodeInput = document.getElementById('metode');
    const methodBtns = document.querySelectorAll('.method-choice');
    const qrisSection = document.getElementById('qris-section');
    const quickCashBox = document.getElementById('quick-cash-box');
    const changeBox = document.getElementById('change-box');
    const changeVal = document.getElementById('change-val');
    const bayarInput = document.getElementById('jumlah_bayar');
    const qrisSelect = document.getElementById('akun_pembayaran_id');
    const qrisImg = document.getElementById('qris-preview-img');
    const qrisMerchant = document.getElementById('qris-merchant-name');

    function formatRp(num) {
        return 'Rp ' + Math.max(0, Math.round(num)).toLocaleString('id-ID');
    }

    function updateChange() {
        if (!bayarInput || !changeVal) return;
        const paid = parseInt(bayarInput.value, 10) || 0;
        const diff = paid - totalTagihan;
        changeVal.textContent = diff >= 0 ? formatRp(diff) : 'Kurang ' + formatRp(Math.abs(diff));
    }

    function recalculatePromo() {
        const prevTotal = totalTagihan;
        let diskon = 0;
        let promoNama = '';

        if (promoSelect && promoSelect.value) {
            const opt = promoSelect.options[promoSelect.selectedIndex];
            promoNama = opt.dataset.nama || '';
            const tipe = opt.dataset.tipe || 'nominal';
            const nilai = parseFloat(opt.dataset.nilai || '0');
            const minBelanja = parseFloat(opt.dataset.min || '0');
            const maksDiskon = parseFloat(opt.dataset.maks || '0');

            if (subtotalAwal < minBelanja) {
                diskon = 0;
                if (promoStatusHelp) {
                    promoStatusHelp.textContent = 'Minimal belanja ' + formatRp(minBelanja) + ' belum terpenuhi untuk promo ini.';
                    promoStatusHelp.style.color = 'var(--status-err-ink, #b91c1c)';
                }
            } else {
                if (tipe === 'persen') {
                    diskon = Math.round(subtotalAwal * (nilai / 100));
                    if (maksDiskon > 0 && diskon > maksDiskon) {
                        diskon = Math.round(maksDiskon);
                    }
                } else {
                    diskon = Math.min(subtotalAwal, Math.round(nilai));
                }

                if (promoStatusHelp) {
                    promoStatusHelp.textContent = 'Promo diterapkan: hemat ' + formatRp(diskon) + '.';
                    promoStatusHelp.style.color = 'var(--color-corten-deep, #1b5e20)';
                }
            }
        } else if (promoStatusHelp) {
            promoStatusHelp.textContent = promoSelect && promoSelect.options.length > 1
                ? 'Pilih promo yang sesuai (mis. cek kartu pelajar/mahasiswa untuk Promo Pelajar).'
                : 'Tidak ada promo yang sedang aktif pada jam/tanggal ini.';
            promoStatusHelp.style.color = '';
        }

        totalTagihan = Math.max(0, subtotalAwal - diskon);

        if (summaryDiskonRow) summaryDiskonRow.hidden = diskon <= 0;
        if (summaryPromoName) summaryPromoName.textContent = promoNama || '-';
        if (summaryDiskonVal) summaryDiskonVal.textContent = '- ' + formatRp(diskon);
        if (summaryTotalVal) summaryTotalVal.textContent = formatRp(totalTagihan);
        if (bannerTotalVal) bannerTotalVal.textContent = formatRp(totalTagihan);
        if (bannerPromoHint) {
            bannerPromoHint.textContent = diskon > 0
                ? 'Hemat ' + formatRp(diskon) + ' (' + promoNama + ')'
                : 'Verifikasi agar tiket masuk dapur';
        }
        if (btnUangPas) btnUangPas.dataset.amount = String(totalTagihan);
        if (bayarHelp) {
            bayarHelp.textContent = 'Untuk QRIS Statis, nominal harus sama persis dengan total tagihan (' + formatRp(totalTagihan) + ').';
        }

        if (bayarInput) {
            bayarInput.min = String(totalTagihan);
            const currentPaid = parseInt(bayarInput.value, 10) || 0;
            const isQris = metodeInput && metodeInput.value === 'qris_statis';
            if (isQris || currentPaid === prevTotal || currentPaid < totalTagihan) {
                bayarInput.value = String(totalTagihan);
            }
        }

        updateChange();
    }

    function updateQrisPreview() {
        if (!qrisSelect || !qrisImg) return;
        const opt = qrisSelect.options[qrisSelect.selectedIndex];
        const imgUrl = opt ? opt.dataset.img : '';
        const name = opt ? opt.dataset.merchant : '';
        if (qrisMerchant) qrisMerchant.textContent = name || 'Pilih merchant QRIS';
        if (imgUrl) {
            qrisImg.src = imgUrl;
            qrisImg.hidden = false;
        } else {
            qrisImg.hidden = true;
        }
    }

    function setMethod(method) {
        if (!metodeInput) return;
        metodeInput.value = method;
        methodBtns.forEach((btn) => btn.setAttribute('aria-pressed', String(btn.dataset.method === method)));
        const isQris = method === 'qris_statis';
        if (qrisSection) qrisSection.hidden = !isQris;
        if (quickCashBox) quickCashBox.hidden = isQris;
        if (changeBox) changeBox.hidden = isQris;
        if (isQris && bayarInput) {
            bayarInput.value = String(totalTagihan);
            bayarInput.readOnly = true;
            updateQrisPreview();
        } else if (bayarInput) {
            bayarInput.readOnly = false;
            updateChange();
        }
    }

    if (promoSelect) promoSelect.addEventListener('change', recalculatePromo);
    methodBtns.forEach((btn) => btn.addEventListener('click', () => setMethod(btn.dataset.method)));
    document.querySelectorAll('.quick-cash').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!bayarInput) return;
            bayarInput.value = String(Math.max(totalTagihan, parseInt(btn.dataset.amount, 10)));
            updateChange();
        });
    });
    if (bayarInput) bayarInput.addEventListener('input', updateChange);
    if (qrisSelect) qrisSelect.addEventListener('change', updateQrisPreview);

    recalculatePromo();
    setMethod(metodeInput ? metodeInput.value : 'tunai');
</script>
@endpush