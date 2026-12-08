@extends('layouts.kasir')

@section('title', 'Dashboard POS Kasir')

@section('content')
<section>
    <h2>Status Shift Kasir</h2>
    @if ($shiftAktif)
        <p>
            <strong>Shift Aktif:</strong> ID #{{ $shiftAktif->id }} (Status: BUKA) |
            <strong>Waktu Buka:</strong> {{ $shiftAktif->waktu_buka }} |
            <strong>Modal Awal:</strong> Rp {{ number_format($shiftAktif->modal_awal, 0, ',', '.') }}
        </p>
    @else
        <div role="alert">
            <strong>Peringatan:</strong> Belum ada shift kasir berstatus <code>buka</code> untuk cabang ini. Kasir tetap dapat mencatat pesanan, tetapi konfirmasi pembayaran membutuhkan shift yang sedang buka.
        </div>
    @endif
</section>

<hr>

<section>
    <h2>Antrean Tagihan Menunggu Pembayaran ({{ $tagihanMenunggu->count() }})</h2>
    <table border="1" cellpadding="6" cellspacing="0">
        <thead>
            <tr>
                <th>No. Antrean</th>
                <th>No. Pesanan</th>
                <th>Asal</th>
                <th>Meja</th>
                <th>Nama Pelanggan</th>
                <th>Waktu Pesan</th>
                <th>Total Tagihan</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($tagihanMenunggu as $tagihan)
                <tr>
                    <td><strong>{{ $tagihan->no_antrean }}</strong></td>
                    <td>{{ $tagihan->no_pesanan }}</td>
                    <td>{{ $tagihan->asal_pesanan === 'qr_meja' ? 'Scan QR Meja' : 'Kasir Walk-in' }}</td>
                    <td>{{ $tagihan->nomor_meja ?? 'Takeaway / Tanpa Meja' }}</td>
                    <td>{{ $tagihan->nama_pelanggan }}</td>
                    <td>{{ $tagihan->waktu_pesan }}</td>
                    <td><strong>Rp {{ number_format($tagihan->total_tagihan, 0, ',', '.') }}</strong></td>
                    <td>
                        <a href="{{ route('kasir.pesanan.bayar', $tagihan->pesanan_id) }}">Proses Bayar / Detail</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8">Tidak ada pesanan yang menunggu pembayaran saat ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</section>

<hr>

<section>
    <h2>Buat Pesanan Baru (Kasir Walk-in)</h2>

    <article>
        <h3>1. Pilih Menu</h3>
        @foreach ($kategoriList as $kategori)
            @if ($kategori->menu->isNotEmpty())
                <h4>{{ $kategori->nama_kategori }}</h4>
                <table border="1" cellpadding="6" cellspacing="0">
                    <thead>
                        <tr>
                            <th>Menu</th>
                            <th>Harga</th>
                            <th>Status</th>
                            <th>Tambah</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($kategori->menu as $menu)
                            <tr>
                                <td>{{ $menu->nama_menu }}</td>
                                <td>Rp {{ number_format($menu->harga, 0, ',', '.') }}</td>
                                <td>{{ $menu->tersedia ? 'Tersedia' : 'Habis' }}</td>
                                <td>
                                    @if ($menu->tersedia)
                                        <form method="POST" action="{{ route('kasir.pos.cart.add') }}">
                                            @csrf
                                            <input type="hidden" name="menu_id" value="{{ $menu->id }}">
                                            <input type="number" name="jumlah" value="1" min="1" max="50" required>
                                            <input type="text" name="catatan_item" placeholder="Catatan item (opsional)" maxlength="150">
                                            <button type="submit">+ Tambah</button>
                                        </form>
                                    @else
                                        <button type="button" disabled>Habis</button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        @endforeach
    </article>

    <article>
        <h3>2. Keranjang Pesanan Kasir</h3>
        @if (empty($cart))
            <p>Keranjang kasir masih kosong.</p>
        @else
            <table border="1" cellpadding="6" cellspacing="0">
                <thead>
                    <tr>
                        <th>Menu</th>
                        <th>Harga</th>
                        <th>Jumlah & Catatan</th>
                        <th>Subtotal</th>
                        <th>Hapus</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($cart as $item)
                        <tr>
                            <td>{{ $item['nama_menu'] }}</td>
                            <td>Rp {{ number_format($item['harga'], 0, ',', '.') }}</td>
                            <td>
                                <form method="POST" action="{{ route('kasir.pos.cart.update') }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="menu_id" value="{{ $item['menu_id'] }}">
                                    <input type="number" name="jumlah" value="{{ $item['jumlah'] }}" min="0" max="50" required>
                                    <input type="text" name="catatan_item" value="{{ $item['catatan_item'] }}" placeholder="Catatan item" maxlength="150">
                                    <button type="submit">Ubah</button>
                                </form>
                            </td>
                            <td>Rp {{ number_format($item['harga'] * $item['jumlah'], 0, ',', '.') }}</td>
                            <td>
                                <form method="POST" action="{{ route('kasir.pos.cart.remove', $item['menu_id']) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="3">Total Tagihan</th>
                        <th colspan="2">Rp {{ number_format($totalCart, 0, ',', '.') }}</th>
                    </tr>
                </tfoot>
            </table>

            <h4>Simpan & Lanjut ke Pembayaran</h4>
            <form method="POST" action="{{ route('kasir.pos.order.store') }}">
                @csrf
                <div>
                    <label for="nama_pelanggan">Nama Pelanggan *</label>
                    <input type="text" id="nama_pelanggan" name="nama_pelanggan" value="{{ old('nama_pelanggan') }}" placeholder="Nama pelanggan" required>
                </div>
                <div>
                    <label for="meja_id">Nomor Meja (Opsional — kosongkan jika Takeaway)</label>
                    <select id="meja_id" name="meja_id">
                        <option value="">-- Takeaway / Tanpa Meja --</option>
                        @foreach ($mejaList as $meja)
                            <option value="{{ $meja->id }}" {{ old('meja_id') == $meja->id ? 'selected' : '' }}>
                                Meja {{ $meja->nomor_meja }} ({{ strtoupper($meja->area) }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="catatan">Catatan Pesanan (Opsional)</label>
                    <textarea id="catatan" name="catatan" rows="2">{{ old('catatan') }}</textarea>
                </div>
                <div>
                    <button type="submit">Simpan Pesanan & Lanjut Bayar</button>
                </div>
            </form>
        @endif
    </article>
</section>

<hr>

<section>
    <h2>Riwayat Pembayaran Lunas Hari Ini</h2>
    <table border="1" cellpadding="6" cellspacing="0">
        <thead>
            <tr>
                <th>Waktu Bayar</th>
                <th>No. Pesanan</th>
                <th>No. Antrean</th>
                <th>Pelanggan</th>
                <th>Metode</th>
                <th>Total Tagihan</th>
                <th>Dibayar</th>
                <th>Kembalian</th>
                <th>Struk</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($riwayatLunasHariIni as $bayar)
                <tr>
                    <td>{{ $bayar->waktu_bayar }}</td>
                    <td>{{ $bayar->pesanan->no_pesanan }}</td>
                    <td>{{ $bayar->pesanan->no_antrean }}</td>
                    <td>{{ $bayar->pesanan->nama_pelanggan }}</td>
                    <td>{{ $bayar->metode === 'tunai' ? 'Tunai' : 'QRIS Statis (' . ($bayar->akunPembayaran->nama_merchant ?? '-') . ')' }}</td>
                    <td>Rp {{ number_format($bayar->jumlah_tagihan, 0, ',', '.') }}</td>
                    <td>Rp {{ number_format($bayar->jumlah_bayar, 0, ',', '.') }}</td>
                    <td>Rp {{ number_format($bayar->kembalian, 0, ',', '.') }}</td>
                    <td>
                        <a href="{{ route('kasir.pesanan.struk', $bayar->pesanan_id) }}">Lihat Struk</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9">Belum ada pembayaran lunas hari ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</section>
@endsection