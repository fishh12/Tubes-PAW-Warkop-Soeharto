<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Models\DetailPesanan;
use App\Models\KategoriMenu;
use App\Models\Meja;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\Promo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderQrController extends Controller
{
    private function findActiveMeja(string $kodeQr): Meja
    {
        $meja = Meja::with('cabang')
            ->where('kode_qr', $kodeQr)
            ->where('aktif', true)
            ->first();

        if (! $meja || ! $meja->cabang || ! $meja->cabang->aktif) {
            abort(404, 'Kode QR meja tidak ditemukan atau sedang tidak aktif.');
        }

        return $meja;
    }

    private function cartKey(int $mejaId): string
    {
        return 'cart_qr_meja_'.$mejaId;
    }

    public function index(string $kode_qr)
    {
        $meja = $this->findActiveMeja($kode_qr);

        $kategoriList = KategoriMenu::with(['menu' => function ($query) {
            $query->where('aktif', true)->orderByDesc('tersedia')->orderBy('nama_menu');
        }])
            ->orderBy('urutan')
            ->get();

        $promoAktifList = Promo::where('aktif', true)
            ->get()
            ->filter(fn (Promo $p) => $p->isBerlakuSaat(now()))
            ->values();

        $cart = session($this->cartKey($meja->id), []);
        $totalTagihan = collect($cart)->sum(fn ($item) => $item['harga'] * $item['jumlah']);

        return view('pelanggan.order.index', compact(
            'meja',
            'kategoriList',
            'promoAktifList',
            'cart',
            'totalTagihan'
        ));
    }

    public function addToCart(Request $request, string $kode_qr)
    {
        $meja = $this->findActiveMeja($kode_qr);

        $validated = $request->validate([
            'menu_id' => ['required', 'integer', 'exists:menu,id'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:50'],
            'catatan_item' => ['nullable', 'string', 'max:150'],
        ]);

        $menu = Menu::where('id', $validated['menu_id'])
            ->where('aktif', true)
            ->where('tersedia', true)
            ->first();

        if (! $menu) {
            return back()->withErrors(['menu' => 'Menu yang dipilih sedang habis atau tidak tersedia.']);
        }

        $key = $this->cartKey($meja->id);
        $cart = session($key, []);

        if (isset($cart[$menu->id])) {
            $cart[$menu->id]['jumlah'] += (int) $validated['jumlah'];
            if (! empty($validated['catatan_item'])) {
                $cart[$menu->id]['catatan_item'] = $validated['catatan_item'];
            }
        } else {
            $cart[$menu->id] = [
                'menu_id' => $menu->id,
                'nama_menu' => $menu->nama_menu,
                'harga' => (float) $menu->harga,
                'jumlah' => (int) $validated['jumlah'],
                'catatan_item' => $validated['catatan_item'] ?? null,
            ];
        }

        session([$key => $cart]);

        return redirect()
            ->route('pelanggan.order', $meja->kode_qr)
            ->with('success', $menu->nama_menu.' ditambahkan ke keranjang.');
    }

    public function updateCart(Request $request, string $kode_qr)
    {
        $meja = $this->findActiveMeja($kode_qr);

        $validated = $request->validate([
            'menu_id' => ['required', 'integer'],
            'jumlah' => ['required', 'integer', 'min:0', 'max:50'],
            'catatan_item' => ['nullable', 'string', 'max:150'],
        ]);

        $key = $this->cartKey($meja->id);
        $cart = session($key, []);
        $menuId = (int) $validated['menu_id'];

        if (isset($cart[$menuId])) {
            if ((int) $validated['jumlah'] === 0) {
                unset($cart[$menuId]);
            } else {
                $cart[$menuId]['jumlah'] = (int) $validated['jumlah'];
                $cart[$menuId]['catatan_item'] = $validated['catatan_item'] ?? null;
            }
            session([$key => $cart]);
        }

        return redirect()
            ->route('pelanggan.order', $meja->kode_qr)
            ->with('success', 'Keranjang diperbarui.');
    }

    public function removeFromCart(string $kode_qr, int $menuId)
    {
        $meja = $this->findActiveMeja($kode_qr);

        $key = $this->cartKey($meja->id);
        $cart = session($key, []);
        unset($cart[$menuId]);
        session([$key => $cart]);

        return redirect()
            ->route('pelanggan.order', $meja->kode_qr)
            ->with('success', 'Item dihapus dari keranjang.');
    }

    public function checkout(Request $request, string $kode_qr)
    {
        $meja = $this->findActiveMeja($kode_qr);

        $validated = $request->validate([
            'nama_pelanggan' => ['required', 'string', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $key = $this->cartKey($meja->id);
        $cart = session($key, []);

        if (empty($cart)) {
            return back()->withErrors(['cart' => 'Keranjang pesanan masih kosong.']);
        }

        $menuIds = array_keys($cart);
        $menus = Menu::whereIn('id', $menuIds)
            ->where('aktif', true)
            ->where('tersedia', true)
            ->get()
            ->keyBy('id');

        if ($menus->count() !== count($menuIds)) {
            return back()->withErrors(['cart' => 'Sebagian menu di keranjang baru saja habis. Silakan periksa kembali keranjang Anda.']);
        }

        $pesanan = DB::transaction(function () use ($meja, $validated, $cart, $menus) {
            $urutanHariIni = Pesanan::where('cabang_id', $meja->cabang_id)
                ->whereDate('waktu_pesan', now()->toDateString())
                ->lockForUpdate()
                ->count() + 1;

            $noAntrean = 'A-'.str_pad((string) $urutanHariIni, 3, '0', STR_PAD_LEFT);
            $noPesanan = 'WS-'.now()->format('YmdHis').'-'.random_int(100, 999);

            $pesananBaru = Pesanan::create([
                'no_pesanan' => $noPesanan,
                'no_antrean' => $noAntrean,
                'cabang_id' => $meja->cabang_id,
                'meja_id' => $meja->id,
                'kasir_id' => null,
                'asal_pesanan' => 'qr_meja',
                'nama_pelanggan' => $validated['nama_pelanggan'],
                'status' => 'menunggu_pembayaran',
                'catatan' => $validated['catatan'] ?? null,
                'waktu_pesan' => now(),
            ]);

            foreach ($cart as $menuId => $item) {
                $menuDb = $menus[$menuId];
                DetailPesanan::create([
                    'pesanan_id' => $pesananBaru->id,
                    'menu_id' => $menuDb->id,
                    'jumlah' => (int) $item['jumlah'],
                    'harga_satuan' => $menuDb->harga,
                    'catatan_item' => $item['catatan_item'] ?? null,
                ]);
            }

            return $pesananBaru;
        });

        session()->forget($key);

        return redirect()->route('pelanggan.order.status', [
            'kode_qr' => $meja->kode_qr,
            'no_pesanan' => $pesanan->no_pesanan,
        ]);
    }

    public function status(string $kode_qr, string $no_pesanan)
    {
        $meja = $this->findActiveMeja($kode_qr);

        $ringkasan = DB::table('v_pesanan_tagihan')
            ->where('no_pesanan', $no_pesanan)
            ->where('meja_id', $meja->id)
            ->first();

        if (! $ringkasan) {
            abort(404, 'Data pesanan tidak ditemukan.');
        }

        $detailItems = DetailPesanan::with('menu')
            ->where('pesanan_id', $ringkasan->pesanan_id)
            ->get();

        $pembayaran = DB::table('pembayaran as pb')
            ->leftJoin('users as u', 'u.id', '=', 'pb.kasir_id')
            ->leftJoin('akun_pembayaran as ap', 'ap.id', '=', 'pb.akun_pembayaran_id')
            ->where('pb.pesanan_id', $ringkasan->pesanan_id)
            ->where('pb.status', 'terverifikasi')
            ->select(
                'pb.metode',
                'pb.nominal_tagihan',
                'pb.nominal_bayar',
                'pb.kembalian',
                'pb.no_referensi',
                'pb.waktu_bayar',
                'u.nama as nama_kasir',
                'ap.nama_merchant'
            )
            ->first();

        $tiket = DB::table('tiket_dapur')
            ->where('pesanan_id', $ringkasan->pesanan_id)
            ->first();

        $panggilanTerakhir = null;
        if ($tiket) {
            $panggilanTerakhir = DB::table('panggilan_antrean')
                ->where('tiket_dapur_id', $tiket->id)
                ->orderByDesc('id')
                ->first();
        }

        return view('pelanggan.order.status', compact(
            'meja',
            'ringkasan',
            'detailItems',
            'pembayaran',
            'panggilanTerakhir'
        ));
    }

    public function downloadReceipt(string $kode_qr, string $no_pesanan)
    {
        $meja = $this->findActiveMeja($kode_qr);

        $ringkasan = DB::table('v_pesanan_tagihan')
            ->where('no_pesanan', $no_pesanan)
            ->where('meja_id', $meja->id)
            ->first();

        if (! $ringkasan) {
            abort(404, 'Data pesanan tidak ditemukan.');
        }

        $pembayaran = DB::table('pembayaran as pb')
            ->leftJoin('users as u', 'u.id', '=', 'pb.kasir_id')
            ->leftJoin('akun_pembayaran as ap', 'ap.id', '=', 'pb.akun_pembayaran_id')
            ->where('pb.pesanan_id', $ringkasan->pesanan_id)
            ->where('pb.status', 'terverifikasi')
            ->select(
                'pb.metode',
                'pb.nominal_tagihan',
                'pb.nominal_bayar',
                'pb.kembalian',
                'pb.no_referensi',
                'pb.waktu_bayar',
                'u.nama as nama_kasir',
                'ap.nama_merchant'
            )
            ->first();

        if (! $pembayaran) {
            return redirect()
                ->route('pelanggan.order.status', [$meja->kode_qr, $ringkasan->no_pesanan])
                ->withErrors(['struk' => 'Struk baru dapat diunduh setelah pembayaran diverifikasi kasir.']);
        }

        $detailItems = DetailPesanan::with('menu')
            ->where('pesanan_id', $ringkasan->pesanan_id)
            ->get();

        $pdf = app('dompdf.wrapper')->loadView('pelanggan.order.struk_pdf', compact(
            'meja',
            'ringkasan',
            'detailItems',
            'pembayaran'
        ));

        return $pdf->download('struk-'.$ringkasan->no_pesanan.'.pdf');
    }
}