<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\AkunPembayaran;
use App\Models\DetailPesanan;
use App\Models\KategoriMenu;
use App\Models\Meja;
use App\Models\Menu;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\Promo;
use App\Models\ShiftKasir;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PosKasirController extends Controller
{
    private function cartKey(): string
    {
        return 'cart_pos_kasir_'.Auth::id();
    }

    private function getActiveShift(int $cabangId): ?ShiftKasir
    {
        return ShiftKasir::where('cabang_id', $cabangId)
            ->where('status', 'buka')
            ->latest('id')
            ->first();
    }

    public function index()
    {
        $user = Auth::user();
        $cabangId = $user->cabang_id;

        $shiftAktif = $this->getActiveShift($cabangId);

        $tagihanMenunggu = DB::table('v_pesanan_tagihan')
            ->where('cabang_id', $cabangId)
            ->where('status', 'menunggu_pembayaran')
            ->orderBy('waktu_pesan')
            ->get();

        $riwayatLunasHariIni = Pembayaran::with(['pesanan.meja', 'akunPembayaran', 'kasir'])
            ->whereHas('pesanan', function ($q) use ($cabangId) {
                $q->where('cabang_id', $cabangId);
            })
            ->whereDate('waktu_bayar', now()->toDateString())
            ->orderByDesc('waktu_bayar')
            ->limit(30)
            ->get();

        $semuaPesananHariIni = DB::table('v_pesanan_tagihan as v')
            ->leftJoin('pembayaran as pb', function ($join) {
                $join->on('pb.pesanan_id', '=', 'v.pesanan_id')
                    ->where('pb.status', '=', 'terverifikasi');
            })
            ->leftJoin('users as uk', 'uk.id', '=', 'pb.kasir_id')
            ->where('v.cabang_id', $cabangId)
            ->whereDate('v.waktu_pesan', now()->toDateString())
            ->select(
                'v.*',
                'pb.metode as metode_bayar',
                'pb.no_referensi',
                'uk.nama as nama_kasir_bayar'
            )
            ->orderByDesc('v.waktu_pesan')
            ->limit(60)
            ->get();

        $kategoriList = KategoriMenu::with(['menu' => function ($query) {
            $query->where('aktif', true)->orderByDesc('tersedia')->orderBy('nama_menu');
        }])
            ->orderBy('urutan')
            ->get();

        $mejaList = Meja::where('cabang_id', $cabangId)
            ->where('aktif', true)
            ->orderBy('area')
            ->orderBy('posisi_baris')
            ->orderBy('posisi_kolom')
            ->orderBy('nomor_meja')
            ->get();

        $pesananAktifPerMeja = Pesanan::where('cabang_id', $cabangId)
            ->whereNotNull('meja_id')
            ->whereIn('status', ['menunggu_pembayaran', 'dibayar', 'diproses', 'siap'])
            ->orderByDesc('waktu_pesan')
            ->get()
            ->unique('meja_id')
            ->keyBy('meja_id');

        $promoAktifList = Promo::where('aktif', true)
            ->get()
            ->filter(fn (Promo $p) => $p->isBerlakuSaat(now()))
            ->values();

        $cart = session($this->cartKey(), []);
        $totalCart = collect($cart)->sum(fn ($item) => $item['harga'] * $item['jumlah']);

        return view('kasir.dashboard', compact(
            'shiftAktif',
            'tagihanMenunggu',
            'riwayatLunasHariIni',
            'semuaPesananHariIni',
            'kategoriList',
            'mejaList',
            'pesananAktifPerMeja',
            'promoAktifList',
            'cart',
            'totalCart'
        ));
    }

    public function addToCart(Request $request)
    {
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
            return back()->withErrors(['menu' => 'Menu tidak tersedia atau sedang habis.']);
        }

        $key = $this->cartKey();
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
            ->route('kasir.dashboard')
            ->with('success', $menu->nama_menu.' ditambahkan ke keranjang kasir.');
    }

    public function updateCart(Request $request)
    {
        $validated = $request->validate([
            'menu_id' => ['required', 'integer'],
            'jumlah' => ['required', 'integer', 'min:0', 'max:50'],
            'catatan_item' => ['nullable', 'string', 'max:150'],
        ]);

        $key = $this->cartKey();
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
            ->route('kasir.dashboard')
            ->with('success', 'Keranjang kasir diperbarui.');
    }

    public function removeFromCart(int $menuId)
    {
        $key = $this->cartKey();
        $cart = session($key, []);
        unset($cart[$menuId]);
        session([$key => $cart]);

        return redirect()
            ->route('kasir.dashboard')
            ->with('success', 'Item dihapus dari keranjang kasir.');
    }

    public function storeOrder(Request $request)
    {
        $user = Auth::user();
        $cabangId = $user->cabang_id;

        $validated = $request->validate([
            'nama_pelanggan' => ['required', 'string', 'max:100'],
            'meja_id' => ['nullable', 'integer', 'exists:meja,id'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        if (! empty($validated['meja_id'])) {
            $mejaValid = Meja::where('id', $validated['meja_id'])
                ->where('cabang_id', $cabangId)
                ->where('aktif', true)
                ->exists();

            if (! $mejaValid) {
                return back()->withErrors(['meja_id' => 'Meja tidak valid untuk cabang ini.']);
            }
        }

        $key = $this->cartKey();
        $cart = session($key, []);

        if (empty($cart)) {
            return back()->withErrors(['cart' => 'Keranjang pesanan kasir masih kosong.']);
        }

        $menuIds = array_keys($cart);
        $menus = Menu::whereIn('id', $menuIds)
            ->where('aktif', true)
            ->where('tersedia', true)
            ->get()
            ->keyBy('id');

        if ($menus->count() !== count($menuIds)) {
            return back()->withErrors(['cart' => 'Sebagian menu di keranjang baru saja habis. Silakan periksa ulang.']);
        }

        $pesanan = DB::transaction(function () use ($user, $cabangId, $validated, $cart, $menus) {
            $urutanHariIni = Pesanan::where('cabang_id', $cabangId)
                ->whereDate('waktu_pesan', now()->toDateString())
                ->lockForUpdate()
                ->count() + 1;

            $noAntrean = 'A-'.str_pad((string) $urutanHariIni, 3, '0', STR_PAD_LEFT);
            $noPesanan = 'WS-'.now()->format('YmdHis').'-'.random_int(100, 999);

            $pesananBaru = Pesanan::create([
                'no_pesanan' => $noPesanan,
                'no_antrean' => $noAntrean,
                'cabang_id' => $cabangId,
                'meja_id' => $validated['meja_id'] ?? null,
                'kasir_id' => $user->id,
                'asal_pesanan' => 'kasir',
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

        return redirect()
            ->route('kasir.pesanan.bayar', $pesanan->id)
            ->with('success', 'Pesanan '.$pesanan->no_pesanan.' berhasil dibuat. Silakan lanjutkan proses pembayaran.');
    }

    public function showPayment(Pesanan $pesanan)
    {
        $cabangId = Auth::user()->cabang_id;
        abort_if($pesanan->cabang_id !== $cabangId, 403);

        if ($pesanan->status !== 'menunggu_pembayaran') {
            if ($pesanan->pembayaran) {
                return redirect()->route('kasir.pesanan.struk', $pesanan->id);
            }

            return redirect()
                ->route('kasir.dashboard')
                ->withErrors(['pesanan' => 'Pesanan ini sudah tidak berstatus menunggu pembayaran.']);
        }

        $shiftAktif = $this->getActiveShift($cabangId);

        $ringkasan = DB::table('v_pesanan_tagihan')
            ->where('pesanan_id', $pesanan->id)
            ->first();

        $detailItems = DetailPesanan::with('menu')
            ->where('pesanan_id', $pesanan->id)
            ->get();

        $akunQrisList = AkunPembayaran::where('cabang_id', $cabangId)
            ->where('aktif', true)
            ->orderByDesc('id')
            ->get();

        $promoAktifList = Promo::where('aktif', true)
            ->get()
            ->filter(fn (Promo $p) => $p->isBerlakuSaat(now()))
            ->values();

        return view('kasir.pesanan.bayar', compact(
            'pesanan',
            'ringkasan',
            'detailItems',
            'shiftAktif',
            'akunQrisList',
            'promoAktifList'
        ));
    }

    public function confirmPayment(Request $request, Pesanan $pesanan)
    {
        $user = Auth::user();
        $cabangId = $user->cabang_id;
        abort_if($pesanan->cabang_id !== $cabangId, 403);

        $shiftAktif = $this->getActiveShift($cabangId);
        if (! $shiftAktif) {
            return back()->withErrors(['shift' => 'Tidak ada shift kasir yang sedang BUKA di cabang ini. Buka shift terlebih dahulu sebelum memproses pembayaran.']);
        }

        $validated = $request->validate([
            'promo_id' => ['nullable', 'integer', 'exists:promo,id'],
            'metode' => ['required', 'in:tunai,qris_statis'],
            'akun_pembayaran_id' => ['nullable', 'integer', 'exists:akun_pembayaran,id'],
            'jumlah_bayar' => ['required', 'numeric', 'min:0'],
            'referensi_pembayaran' => ['nullable', 'string', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        if ($validated['metode'] === 'qris_statis' && empty($validated['akun_pembayaran_id'])) {
            return back()
                ->withInput()
                ->withErrors(['akun_pembayaran_id' => 'Pilih akun merchant QRIS statis untuk metode pembayaran QRIS.']);
        }

        $subtotal = (float) DetailPesanan::where('pesanan_id', $pesanan->id)
            ->selectRaw('COALESCE(SUM(jumlah * harga_satuan), 0) as total')
            ->value('total');

        $promoId = null;
        $diskonNominal = 0.0;

        if (! empty($validated['promo_id'])) {
            $promo = Promo::find($validated['promo_id']);

            if (! $promo || ! $promo->isBerlakuSaat(now())) {
                return back()
                    ->withInput()
                    ->withErrors(['promo_id' => 'Promo yang dipilih sudah tidak aktif atau di luar jam/tanggal berlaku.']);
            }

            $minimalBelanja = (float) ($promo->minimal_belanja ?? 0);
            if ($subtotal < $minimalBelanja) {
                return back()
                    ->withInput()
                    ->withErrors(['promo_id' => 'Minimal belanja Rp '.number_format($minimalBelanja, 0, ',', '.').' belum terpenuhi untuk promo ini.']);
            }

            $diskonNominal = (float) $promo->hitungDiskon($subtotal);
            if (($subtotal - $diskonNominal) <= 0) {
                return back()
                    ->withInput()
                    ->withErrors(['promo_id' => 'Total tagihan setelah diskon harus lebih dari Rp 0.']);
            }

            $promoId = $promo->id;
        }

        $pesanan->update([
            'promo_id' => $promoId,
            'diskon_nominal' => $diskonNominal,
        ]);

        $akunPembayaranId = $validated['metode'] === 'qris_statis'
            ? (int) $validated['akun_pembayaran_id']
            : null;

        try {
            DB::statement('CALL sp_konfirmasi_pembayaran(?, ?, ?, ?, ?, ?, ?, ?)', [
                $pesanan->id,
                $shiftAktif->id,
                $user->id,
                ($validated['metode'] === 'qris_statis' && ! empty($akunPembayaranId)) ? (int) $akunPembayaranId : null,
                $validated['metode'],
                $validated['jumlah_bayar'],
                $validated['referensi_pembayaran'] ?? null,
                $validated['catatan'] ?? null,
            ]);
        } catch (QueryException $e) {
            $pesanan->update([
                'promo_id' => null,
                'diskon_nominal' => 0,
            ]);

            $pesanError = $e->errorInfo[2] ?? 'Gagal memproses konfirmasi pembayaran.';

            return back()->withInput()->withErrors(['sp_error' => $pesanError]);
        }

        return redirect()
            ->route('kasir.pesanan.struk', $pesanan->id)
            ->with('success', 'Pembayaran berhasil dikonfirmasi dan tiket dapur telah diterbitkan.');
    }

    public function cancelOrder(Request $request, Pesanan $pesanan)
    {
        $user = Auth::user();
        abort_if($pesanan->cabang_id !== $user->cabang_id, 403);

        $validated = $request->validate([
            'alasan' => ['required', 'string', 'max:255'],
        ]);

        try {
            DB::statement('CALL sp_batalkan_pesanan(?, ?, ?)', [
                $pesanan->id,
                $user->id,
                $validated['alasan'],
            ]);
        } catch (QueryException $e) {
            $pesanError = $e->errorInfo[2] ?? 'Gagal membatalkan pesanan.';

            return back()->withErrors(['sp_error' => $pesanError]);
        }

        return redirect()
            ->route('kasir.dashboard')
            ->with('success', 'Pesanan '.$pesanan->no_pesanan.' berhasil dibatalkan.');
    }

    public function receipt(Pesanan $pesanan)
    {
        abort_if($pesanan->cabang_id !== Auth::user()->cabang_id, 403);

        $pesanan->load(['cabang', 'meja', 'kasir', 'promo', 'detailPesanan.menu', 'pembayaran.akunPembayaran', 'pembayaran.kasir']);

        if (! $pesanan->pembayaran) {
            return redirect()
                ->route('kasir.pesanan.bayar', $pesanan->id)
                ->withErrors(['pembayaran' => 'Pesanan ini belum memiliki data pembayaran lunas.']);
        }

        return view('kasir.pesanan.struk', compact('pesanan'));
    }
}