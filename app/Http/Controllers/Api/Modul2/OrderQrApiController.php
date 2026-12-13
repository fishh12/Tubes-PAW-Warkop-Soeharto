<?php

namespace App\Http\Controllers\Api\Modul2;

use App\Http\Controllers\Controller;
use App\Models\DetailPesanan;
use App\Models\KategoriMenu;
use App\Models\Meja;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\Promo;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class OrderQrApiController extends Controller
{
    use ApiResponse;

    private function findActiveMeja(string $kodeQr): ?Meja
    {
        $meja = Meja::with('cabang')
            ->where('kode_qr', $kodeQr)
            ->where('aktif', true)
            ->first();

        if (! $meja || ! $meja->cabang || ! $meja->cabang->aktif) {
            return null;
        }

        return $meja;
    }

    public function index(string $kode_qr)
    {
        $meja = $this->findActiveMeja($kode_qr);
        if (! $meja) {
            return $this->fail('Kode QR meja tidak ditemukan atau sedang tidak aktif.', 404);
        }

        $kategoriList = KategoriMenu::with(['menu' => function ($query) {
            $query->where('aktif', true)
                ->orderByDesc('tersedia')
                ->orderBy('nama_menu');
        }])
            ->orderBy('urutan')
            ->get();

        $promoAktifList = Promo::where('aktif', true)
            ->get()
            ->filter(fn (Promo $p) => $p->isBerlakuSaat(now()))
            ->values();

        return $this->ok([
            'meja' => [
                'id' => $meja->id,
                'kode_qr' => $meja->kode_qr,
                'nomor_meja' => $meja->nomor_meja,
                'area' => $meja->area,
                'cabang' => [
                    'id' => $meja->cabang->id,
                    'nama_cabang' => $meja->cabang->nama_cabang,
                    'alamat' => $meja->cabang->alamat ?? null,
                ],
            ],
            'kategori' => $kategoriList,
            'promo_aktif' => $promoAktifList,
        ], 'Katalog menu meja berhasil diambil.');
    }

    public function checkout(Request $request, string $kode_qr)
    {
        $meja = $this->findActiveMeja($kode_qr);
        if (! $meja) {
            return $this->fail('Kode QR meja tidak ditemukan atau sedang tidak aktif.', 404);
        }

        $validator = Validator::make($request->all(), [
            'nama_pelanggan' => ['required', 'string', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_id' => ['required', 'integer', 'exists:menu,id'],
            'items.*.jumlah' => ['required', 'integer', 'min:1', 'max:50'],
            'items.*.catatan_item' => ['nullable', 'string', 'max:150'],
        ]);

        if ($validator->fails()) {
            return $this->fail('Validasi pesanan gagal.', 422, $validator->errors());
        }

        $validated = $validator->validated();
        $menuIds = collect($validated['items'])->pluck('menu_id')->unique()->values()->all();

        $menus = Menu::whereIn('id', $menuIds)
            ->where('aktif', true)
            ->where('tersedia', true)
            ->get()
            ->keyBy('id');

        if ($menus->count() !== count($menuIds)) {
            return $this->fail('Sebagian menu yang dipilih sedang habis atau tidak tersedia.', 422);
        }

        $pesanan = DB::transaction(function () use ($meja, $validated, $menus) {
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

            foreach ($validated['items'] as $item) {
                $menuDb = $menus[(int) $item['menu_id']];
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

        $pesanan->load(['meja', 'cabang', 'detailPesanan.menu']);
        $subtotal = $pesanan->detailPesanan->sum(fn ($d) => (float) $d->harga_satuan * (int) $d->jumlah);

        return $this->ok([
            'pesanan' => $pesanan,
            'subtotal' => $subtotal,
        ], 'Pesanan berhasil dibuat. Silakan lakukan pembayaran di kasir.', 201);
    }

    public function status(string $kode_qr, string $no_pesanan)
    {
        $meja = $this->findActiveMeja($kode_qr);
        if (! $meja) {
            return $this->fail('Kode QR meja tidak ditemukan atau sedang tidak aktif.', 404);
        }

        $ringkasan = DB::table('v_pesanan_tagihan')
            ->where('no_pesanan', $no_pesanan)
            ->where('meja_id', $meja->id)
            ->first();

        if (! $ringkasan) {
            return $this->fail('Data pesanan tidak ditemukan.', 404);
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

        return $this->ok([
            'meja' => $meja,
            'ringkasan' => $ringkasan,
            'items' => $detailItems,
            'pembayaran' => $pembayaran,
            'tiket_dapur' => $tiket,
            'panggilan_terakhir' => $panggilanTerakhir,
        ], 'Status pesanan berhasil diambil.');
    }

    public function receipt(string $kode_qr, string $no_pesanan)
    {
        $meja = $this->findActiveMeja($kode_qr);
        if (! $meja) {
            return $this->fail('Kode QR meja tidak ditemukan atau sedang tidak aktif.', 404);
        }

        $ringkasan = DB::table('v_pesanan_tagihan')
            ->where('no_pesanan', $no_pesanan)
            ->where('meja_id', $meja->id)
            ->first();

        if (! $ringkasan) {
            return $this->fail('Data pesanan tidak ditemukan.', 404);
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
            return $this->fail('Struk baru dapat diakses setelah pembayaran diverifikasi kasir.', 422);
        }

        $detailItems = DetailPesanan::with('menu')
            ->where('pesanan_id', $ringkasan->pesanan_id)
            ->get();

        return $this->ok([
            'meja' => $meja,
            'ringkasan' => $ringkasan,
            'items' => $detailItems,
            'pembayaran' => $pembayaran,
            'pdf_url' => url("/order/{$meja->kode_qr}/status/{$ringkasan->no_pesanan}/struk"),
        ], 'Data struk pembayaran berhasil diambil.');
    }
}