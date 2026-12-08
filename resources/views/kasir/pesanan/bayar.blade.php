@extends('layouts.kasir')

@section('title', 'Konfirmasi Pembayaran ' . $pesanan->no_pesanan)

@section('content')
<section>
    <p><a href="{{ route('kasir.dashboard') }}">&larr; Kembali ke Dashboard POS</a></p>
    <h2>Konfirmasi Pembayaran Pesanan</h2>

    <dl>
        <dt>No. Pesanan</dt>
        <dd><strong>{{ $pesanan->no_pesanan }}</strong></dd>

        <dt>No. Antrean</dt>
        <dd><strong>{{ $pesanan->no_antrean }}</strong></dd>

        <dt>Nama Pelanggan</dt>
        <dd>{{ $pesanan->nama_pelanggan }}</dd>

        <dt>Asal Pesanan & Meja</dt>
        <dd>
            {{ $pesanan->asal_pesanan === 'qr_meja' ? 'Scan QR Meja' : 'Kasir Walk-in' }} —
            {{ $ringkasan->nomor_meja ?? 'Takeaway / Tanpa Meja' }}
        </dd>

        <dt>Catatan Pesanan</dt>
        <dd>{{ $pesanan->catatan ?? '-' }}</dd>
    </dl>

    <h3>Rincian Item</h3>
    <table border="1" cellpadding="6" cellspacing="0">
        <thead>
            <tr>
                <th>Menu</th>
                <th>Catatan</th>
                <th>Jumlah</th>
                <th>Harga Satuan</th>
                <th>Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($detailItems as $item)
                <tr>
                    <td>{{ $item->menu->nama_menu }}</td>
                    <td>{{ $item->catatan_item ?? '-' }}</td>
                    <td>{{ $item->jumlah }}</td>
                    <td>Rp {{ number_format($item->harga_satuan, 0, ',', '.') }}</td>
                    <td>Rp {{ number_format($item->jumlah * $item->harga_satuan, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <th colspan="4">Total Tagihan</th>
                <th>Rp {{ number_format($ringkasan->total_tagihan, 0, ',', '.') }}</th>
            </tr>
        </tfoot>
    </table>
</section>

<hr>

@if ($akunQrisList->isNotEmpty())
    <section>
        <h3>Kode QRIS Statis Cabang (Tunjukkan ke Pelanggan jika Bayar QRIS)</h3>
        @foreach ($akunQrisList as $akun)
            <article>
                <p><strong>{{ $akun->nama_merchant }}</strong> (ID Akun: {{ $akun->id }})</p>
                @if ($akun->gambar_qris && \Illuminate\Support\Facades\Storage::disk('public')->exists($akun->gambar_qris))
                    <img src="{{ asset('storage/' . $akun->gambar_qris) }}" alt="QRIS {{ $akun->nama_merchant }}" width="220">
                @endif
            </article>
        @endforeach
    </section>
    <hr>
@endif

<section>
    <h3>Form Verifikasi Pembayaran</h3>
    @if (!$shiftAktif)
        <div role="alert">
            <strong>Shift Kasir Belum Dibuka!</strong> Anda tidak dapat memproses pembayaran sebelum shift kasir berstatus <code>buka</code>.
        </div>
    @else
        <form method="POST" action="{{ route('kasir.pesanan.bayar.store', $pesanan->id) }}">
            @csrf
            <div>
                <label for="metode">Metode Pembayaran *</label>
                <select id="metode" name="metode" required>
                    <option value="tunai" {{ old('metode') === 'tunai' ? 'selected' : '' }}>Tunai (Cash)</option>
                    <option value="qris_statis" {{ old('metode') === 'qris_statis' ? 'selected' : '' }}>QRIS Statis</option>
                </select>
            </div>

            <div>
                <label for="akun_pembayaran_id">Akun Merchant QRIS (Wajib jika metode QRIS Statis)</label>
                <select id="akun_pembayaran_id" name="akun_pembayaran_id">
                    <option value="">-- Pilih Akun QRIS (Kosongkan jika Tunai) --</option>
                    @foreach ($akunQrisList as $akun)
                        <option value="{{ $akun->id }}" {{ old('akun_pembayaran_id') == $akun->id ? 'selected' : '' }}>
                            {{ $akun->nama_merchant }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="jumlah_bayar">Nominal Uang Diterima / Dibayar (Rp) *</label>
                <input
                    type="number"
                    id="jumlah_bayar"
                    name="jumlah_bayar"
                    step="1"
                    min="{{ (int) $ringkasan->total_tagihan }}"
                    value="{{ old('jumlah_bayar', (int) $ringkasan->total_tagihan) }}"
                    required
                >
                <small>Total tagihan: Rp {{ number_format($ringkasan->total_tagihan, 0, ',', '.') }}. Untuk QRIS isi sama persis dengan total tagihan.</small>
            </div>

            <div>
                <label for="referensi_pembayaran">Nomor Referensi / Approval QRIS (Opsional)</label>
                <input type="text" id="referensi_pembayaran" name="referensi_pembayaran" value="{{ old('referensi_pembayaran') }}" maxlength="100" placeholder="Mis. RRN / ID Transaksi e-Wallet">
            </div>

            <div>
                <label for="catatan">Catatan Pembayaran (Opsional)</label>
                <input type="text" id="catatan" name="catatan" value="{{ old('catatan') }}">
            </div>

            <div>
                <button type="submit">Konfirmasi Lunas & Terbitkan Tiket Dapur</button>
            </div>
        </form>
    @endif
</section>

<hr>

<section>
    <h3>Batalkan Pesanan</h3>
    <form method="POST" action="{{ route('kasir.pesanan.batal', $pesanan->id) }}" onsubmit="return confirm('Yakin ingin membatalkan pesanan ini?');">
        @csrf
        <div>
            <label for="alasan">Alasan Pembatalan *</label>
            <input type="text" id="alasan" name="alasan" placeholder="Contoh: Pelanggan membatalkan pesanan / salah input" required maxlength="255">
        </div>
        <div>
            <button type="submit">Batalkan Pesanan Ini</button>
        </div>
    </form>
</section>
@endsection