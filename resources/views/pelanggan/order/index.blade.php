<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesan Mandiri Meja {{ $meja->nomor_meja }} - Warkop Soeharto</title>
</head>
<body>
    <header>
        <h1>{{ $meja->cabang->nama_cabang }}</h1>
        <p>Meja: <strong>{{ $meja->nomor_meja }}</strong> ({{ strtoupper($meja->area) }}) | Kode QR: {{ $meja->kode_qr }}</p>
    </header>

    <main>
        @if (session('success'))
            <div role="alert">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div role="alert">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section>
            <h2>Daftar Menu</h2>
            @foreach ($kategoriList as $kategori)
                @if ($kategori->menu->isNotEmpty())
                    <article>
                        <h3>{{ $kategori->nama_kategori }}</h3>
                        <table border="1" cellpadding="6" cellspacing="0">
                            <thead>
                                <tr>
                                    <th>Foto</th>
                                    <th>Menu</th>
                                    <th>Deskripsi</th>
                                    <th>Harga</th>
                                    <th>Status</th>
                                    <th>Tambah ke Keranjang</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($kategori->menu as $menu)
                                    <tr>
                                        <td>
                                            @if ($menu->foto_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($menu->foto_path))
                                                <img src="{{ asset('storage/' . $menu->foto_path) }}" alt="{{ $menu->nama_menu }}" width="70">
                                            @else
                                                <span>-</span>
                                            @endif
                                        </td>
                                        <td><strong>{{ $menu->nama_menu }}</strong></td>
                                        <td>{{ $menu->deskripsi ?? '-' }}</td>
                                        <td>Rp {{ number_format($menu->harga, 0, ',', '.') }}</td>
                                        <td>{{ $menu->tersedia ? 'Tersedia' : 'Habis' }}</td>
                                        <td>
                                            @if ($menu->tersedia)
                                                <form method="POST" action="{{ route('pelanggan.order.cart.add', $meja->kode_qr) }}">
                                                    @csrf
                                                    <input type="hidden" name="menu_id" value="{{ $menu->id }}">
                                                    <label>
                                                        Qty:
                                                        <input type="number" name="jumlah" value="1" min="1" max="50" required>
                                                    </label>
                                                    <label>
                                                        Catatan:
                                                        <input type="text" name="catatan_item" placeholder="Opsional (mis. pedas / es sedikit)" maxlength="150">
                                                    </label>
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
                    </article>
                @endif
            @endforeach
        </section>

        <hr>

        <section>
            <h2>Keranjang Pesanan</h2>
            @if (empty($cart))
                <p>Keranjang masih kosong. Silakan pilih menu di atas.</p>
            @else
                <table border="1" cellpadding="6" cellspacing="0">
                    <thead>
                        <tr>
                            <th>Menu</th>
                            <th>Harga Satuan</th>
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
                                    <form method="POST" action="{{ route('pelanggan.order.cart.update', $meja->kode_qr) }}">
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
                                    <form method="POST" action="{{ route('pelanggan.order.cart.remove', [$meja->kode_qr, $item['menu_id']]) }}">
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
                            <th colspan="2">Rp {{ number_format($totalTagihan, 0, ',', '.') }}</th>
                        </tr>
                    </tfoot>
                </table>

                <h3>Konfirmasi & Kirim Pesanan</h3>
                <form method="POST" action="{{ route('pelanggan.order.checkout', $meja->kode_qr) }}">
                    @csrf
                    <div>
                        <label for="nama_pelanggan">Nama Pemesan *</label>
                        <input type="text" id="nama_pelanggan" name="nama_pelanggan" value="{{ old('nama_pelanggan') }}" placeholder="Masukkan nama Anda" required>
                    </div>
                    <div>
                        <label for="catatan">Catatan Tambahan Pesanan (Opsional)</label>
                        <textarea id="catatan" name="catatan" rows="2" placeholder="Catatan umum untuk dapur/kasir">{{ old('catatan') }}</textarea>
                    </div>
                    <div>
                        <button type="submit">Buat Pesanan Sekarang</button>
                    </div>
                </form>
            @endif
        </section>
    </main>
</body>
</html>