<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Status Pesanan {{ $pesanan->no_antrean }} — Warkop Soeharto</title>
</head>
<body>
    @php
        $langkah = [
            'menunggu_pembayaran' => ['label' => 'Silakan Bayar di Kasir (Tunai / QRIS Statis)', 'step' => 1],
            'dibayar'             => ['label' => 'Pembayaran Terverifikasi — Masuk Antrean Dapur', 'step' => 2],
            'diproses'            => ['label' => 'Pesanan Sedang Dimasak / Diracik', 'step' => 3],
            'siap'                => ['label' => 'SIAP DIAMBIL! Silakan Ambil Pesanan di Counter', 'step' => 4],
            'selesai'             => ['label' => 'Pesanan Sudah Diambil — Selamat Menikmati!', 'step' => 5],
            'dibatalkan'          => ['label' => 'Pesanan Dibatalkan', 'step' => 0],
        ];
        $info = $langkah[$pesanan->status] ?? ['label' => $pesanan->status, 'step' => 1];
    @endphp

    <main>
        <header>
            <p>{{ $pesanan->nama_cabang }}</p>
            <h1>Nomor Antrean: {{ $pesanan->no_antrean }}</h1>
            <p>
                Nama: <strong>{{ $pesanan->nama_pelanggan }}</strong><br>
                No. Pesanan: {{ $pesanan->no_pesanan }}
                @if ($pesanan->nomor_meja)
                    | Meja {{ $pesanan->nomor_meja }} ({{ ucfirst($pesanan->area_meja) }})
                @endif
            </p>
            <hr>
        </header>

        <section>
            <h2>Status Saat Ini: <span id="status-label">{{ $info['label'] }}</span></h2>

            @if (in_array($pesanan->status, ['menunggu_pembayaran', 'dibayar', 'diproses', 'siap']))
                <button id="btn-notif" type="button">
                    Aktifkan Notifikasi &amp; Getaran HP Saat Pesanan Siap
                </button>
                <p id="notif-hint">Halaman ini memantau otomatis setiap 3 detik tanpa perlu login.</p>
            @endif

            @if ($pesanan->status === 'selesai')
                <p>
                    <strong>Pengingat Self-Service:</strong>
                    Setelah selesai makan dan minum, mohon bantu kembalikan piring &amp; gelas kotor ke titik pengembalian (drop-off) yang tersedia di area indoor maupun outdoor. Terima kasih!
                </p>
            @endif
        </section>

        <hr>

        <section>
            <h2>Progres Pesanan Self-Service</h2>
            @php
                $steps = [
                    1 => 'Pembayaran di Kasir (Tunai / QRIS Statis)',
                    2 => 'Pesanan Masuk Antrean Dapur',
                    3 => 'Sedang Dimasak / Diracik',
                    4 => 'Pesanan Siap — Ambil Sendiri di Counter',
                    5 => 'Pesanan Diambil (Kembalikan Piring & Gelas Setelah Selesai)',
                ];
            @endphp
            <ol>
                @foreach ($steps as $num => $teks)
                    <li>
                        @if ($info['step'] >= $num)
                            <strong>[SELESAI] {{ $teks }}</strong>
                        @else
                            {{ $teks }}
                        @endif
                    </li>
                @endforeach
            </ol>
        </section>

        <hr>

        <section>
            <h2>Rincian Pesanan</h2>
            <ul>
                @foreach ($items as $it)
                    <li>
                        {{ $it->jumlah }}x {{ $it->nama_menu }} —
                        Rp{{ number_format($it->jumlah * $it->harga_satuan, 0, ',', '.') }}
                        @if ($it->catatan_item)
                            (Catatan: {{ $it->catatan_item }})
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    </main>

    <script>
        const API_STATUS = @json(route('status.pelanggan.api', $pesanan->no_pesanan));
        let currentStatus = @json($pesanan->status);
        let lastPanggilanId = @json($panggilan_terakhir->id ?? null);

        const btnNotif = document.getElementById('btn-notif');
        const notifHint = document.getElementById('notif-hint');

        if (btnNotif) {
            btnNotif.addEventListener('click', async () => {
                if ('Notification' in window) {
                    const perm = await Notification.requestPermission();
                    notifHint.textContent = perm === 'granted'
                        ? 'Notifikasi & getaran HP aktif! Anda akan diberi tahu saat pesanan siap.'
                        : 'Izin notifikasi ditolak; pantau layar ini atau dengarkan panggilan mic.';
                } else {
                    notifHint.textContent = 'Browser tidak mendukung notifikasi; pantau layar antrean.';
                }
                if ('vibrate' in navigator) navigator.vibrate(120);
            });
        }

        function beriPeringatanSiap(noAntrean, nama) {
            if ('vibrate' in navigator) {
                navigator.vibrate([300, 150, 300, 150, 500]);
            }
            if ('Notification' in window && Notification.permission === 'granted') {
                new Notification('Pesanan Anda SIAP! — Warkop Soeharto', {
                    body: `Antrean ${noAntrean} (${nama}), silakan ambil pesanan Anda di counter.`,
                });
            }
        }

        if (!['selesai', 'dibatalkan'].includes(currentStatus)) {
            setInterval(async () => {
                try {
                    const res = await fetch(API_STATUS, { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) return;
                    const data = await res.json();

                    const baruSiap = (data.status === 'siap' && currentStatus !== 'siap');
                    const panggilUlang = (data.panggilan_id && data.panggilan_id !== lastPanggilanId);

                    if (baruSiap || panggilUlang) {
                        beriPeringatanSiap(data.no_antrean, data.nama_pelanggan);
                    }

                    if (data.status !== currentStatus || panggilUlang) {
                        window.location.reload();
                    }
                } catch (_) {}
            }, 3000);
        }
    </script>
</body>
</html>
