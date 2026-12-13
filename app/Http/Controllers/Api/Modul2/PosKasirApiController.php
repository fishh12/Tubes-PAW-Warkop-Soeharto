<?php

namespace App\Http\Controllers\Api\Modul2;

use App\Http\Controllers\Controller;
use App\Models\AkunPembayaran;
use App\Models\DetailPesanan;
use App\Models\Meja;
use App\Models\Menu;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\Promo;
use App\Models\ShiftKasir;
use App\Traits\ApiResponse;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class PosKasirApiController extends Controller
{
    use ApiResponse;

    private function getActiveShift(int $cabangId): ?ShiftKasir
    {
        return ShiftKasir::where('cabang_id', $cabangId)
            ->where('status', 'buka')
            ->latest('id')
            ->first();
    }

    public function dashboard(Request $request)
    {
        $cabangId = $request->user()->cabang_id;

        $shiftAktif = $this->getActiveShift($cabangId);

        $tagihanMenunggu = DB::table('v_pesanan_tagihan')
            ->where('cabang_id', $cabangId)
            ->where('status', 'menunggu_pembayaran')
            ->orderBy('waktu_pesan')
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

        $riwayatLunasHariIni = Pembayaran::with(['pesanan.meja', 'akunPembayaran', 'kasir'])
            ->whereHas('pesanan', fn ($q) => $q->where('cabang_id', $cabangId))
            ->whereDate('waktu_bayar', now()->toDateString())
            ->orderByDesc('waktu_bayar')
            ->limit(30)
            ->get();

        $promoAktifList = Promo::where('aktif', true)
            ->get()
            ->filter(fn (Promo $p) => $p->isBerlakuSaat(now()))
            ->values();

        $akunQrisAktif = AkunPembayaran::where('cabang_id', $cabangId)
            ->where('aktif', true)
            ->orderByDesc('id')
            ->get();

        return $this->ok([
            'shift_aktif' => $shiftAktif,
            'tagihan_menunggu' => $tagihanMenunggu,
            'semua_pesanan_hari_ini' => $semuaPesananHariIni,
            'riwayat_lunas_hari_ini' => $riwayatLunasHariIni,
            'promo_aktif' => $promoAktifList,
            'akun_qris_aktif' => $akunQrisAktif,
        ], 'Data workspace POS kasir berhasil diambil.');
    }

    public function denahMeja(Request $request)
    {
        $cabangId = $request->user()->cabang_id;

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

        $denah = $mejaList->map(function (Meja $meja) use ($pesananAktifPerMeja) {
            $pesananAktif = $pesananAktifPerMeja->get($meja->id);

            return [
                'id' => $meja->id,
                'nomor_meja' => $meja->nomor_meja,
                'kode_qr' => $meja->kode_qr,
                'area' => $meja->area,
                'kapasitas' => $meja->kapasitas ?? null,
                'posisi_baris' => $meja->posisi_baris,
                'posisi_kolom' => $meja->posisi_kolom,
                'status_okupansi' => $pesananAktif ? 'terisi' : 'kosong',
                'pesanan_aktif' => $pesananAktif ? [
                    'id' => $pesananAktif->id,
                    'no_pesanan' => $pesananAktif->no_pesanan,
                    'no_antrean' => $pesananAktif->no_antrean,
                    'nama_pelanggan' => $pesananAktif->nama_pelanggan,
                    'status' => $pesananAktif->status,
                    'waktu_pesan' => $pesananAktif->waktu_pesan,
                ] : null,
            ];
        });

        return $this->ok($denah, 'Data denah dan okupansi meja berhasil diambil.');
    }

    public function storeOrder(Request $request)
    {
        $user = $request->user();
        $cabangId = $user->cabang_id;

        $validator = Validator::make($request->all(), [
            'nama_pelanggan' => ['required', 'string', 'max:100'],
            'meja_id' => ['nullable', 'integer', 'exists:meja,id'],
            'catatan' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_id' => ['required', 'integer', 'exists:menu,id'],
            'items.*.jumlah' => ['required', 'integer', 'min:1', 'max:50'],
            'items.*.catatan_item' => ['nullable', 'string', 'max:150'],
        ]);

        if ($validator->fails()) {
            return $this->fail('Validasi pesanan kasir gagal.', 422, $validator->errors());
        }

        $validated = $validator->validated();

        if (! empty($validated['meja_id'])) {
            $mejaValid = Meja::where('id', $validated['meja_id'])
                ->where('cabang_id', $cabangId)
                ->where('aktif', true)
                ->exists();

            if (! $mejaValid) {
                return $this->fail('Meja tidak valid untuk cabang ini.', 422, [
                    'meja_id' => ['Meja tidak valid untuk cabang ini.'],
                ]);
            }
        }

        $menuIds = collect($validated['items'])->pluck('menu_id')->unique()->values()->all();
        $menus = Menu::whereIn('id', $menuIds)
            ->where('aktif', true)
            ->where('tersedia', true)
            ->get()
            ->keyBy('id');

        if ($menus->count() !== count($menuIds)) {
            return $this->fail('Sebagian menu yang dipilih sedang habis atau tidak tersedia.', 422);
        }

        $pesanan = DB::transaction(function () use ($user, $cabangId, $validated, $menus) {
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

        return $this->ok(
            $pesanan,
            'Pesanan '.$pesanan->no_pesanan.' berhasil dibuat. Silakan lanjutkan proses pembayaran.',
            201
        );
    }

    public function showOrder(Request $request, Pesanan $pesanan)
    {
        $cabangId = $request->user()->cabang_id;
        if ((int) $pesanan->cabang_id !== (int) $cabangId) {
            return $this->fail('Anda tidak memiliki akses ke pesanan cabang lain.', 403);
        }

        $ringkasan = DB::table('v_pesanan_tagihan')
            ->where('pesanan_id', $pesanan->id)
            ->first();

        $pesanan->load(['meja', 'cabang', 'promo', 'detailPesanan.menu', 'pembayaran.akunPembayaran', 'pembayaran.kasir']);

        return $this->ok([
            'pesanan' => $pesanan,
            'ringkasan' => $ringkasan,
            'shift_aktif' => $this->getActiveShift($cabangId),
        ], 'Detail pesanan berhasil diambil.');
    }

    public function confirmPayment(Request $request, Pesanan $pesanan)
    {
        $user = $request->user();
        $cabangId = $user->cabang_id;

        if ((int) $pesanan->cabang_id !== (int) $cabangId) {
            return $this->fail('Anda tidak memiliki akses ke pesanan cabang lain.', 403);
        }

        if ($pesanan->status !== 'menunggu_pembayaran') {
            return $this->fail('Pesanan ini sudah tidak berstatus menunggu pembayaran.', 422);
        }

        $shiftAktif = $this->getActiveShift($cabangId);
        if (! $shiftAktif) {
            return $this->fail(
                'Tidak ada shift kasir yang sedang BUKA di cabang ini. Buka shift terlebih dahulu sebelum memproses pembayaran.',
                422
            );
        }

        $validator = Validator::make($request->all(), [
            'promo_id' => ['nullable', 'integer', 'exists:promo,id'],
            'metode' => ['required', 'in:tunai,qris_statis'],
            'akun_pembayaran_id' => ['nullable', 'integer', 'exists:akun_pembayaran,id'],
            'jumlah_bayar' => ['required', 'numeric', 'min:0'],
            'referensi_pembayaran' => ['nullable', 'string', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        if ($validator->fails()) {
            return $this->fail('Validasi pembayaran gagal.', 422, $validator->errors());
        }

        $validated = $validator->validated();

        if ($validated['metode'] === 'qris_statis' && empty($validated['akun_pembayaran_id'])) {
            return $this->fail('Pilih akun merchant QRIS statis untuk metode pembayaran QRIS.', 422, [
                'akun_pembayaran_id' => ['Pilih akun merchant QRIS statis untuk metode pembayaran QRIS.'],
            ]);
        }

        $subtotal = (float) DetailPesanan::where('pesanan_id', $pesanan->id)
            ->selectRaw('COALESCE(SUM(jumlah * harga_satuan), 0) as total')
            ->value('total');

        $promoId = null;
        $diskonNominal = 0.0;

        if (! empty($validated['promo_id'])) {
            $promo = Promo::find($validated['promo_id']);

            if (! $promo || ! $promo->isBerlakuSaat(now())) {
                return $this->fail('Promo yang dipilih sudah tidak aktif atau di luar jam/tanggal berlaku.', 422);
            }

            $minimalBelanja = (float) ($promo->minimal_belanja ?? 0);
            if ($subtotal < $minimalBelanja) {
                return $this->fail(
                    'Minimal belanja Rp '.number_format($minimalBelanja, 0, ',', '.').' belum terpenuhi untuk promo ini.',
                    422
                );
            }

            $diskonNominal = (float) $promo->hitungDiskon($subtotal);
            if (($subtotal - $diskonNominal) <= 0) {
                return $this->fail('Total tagihan setelah diskon harus lebih dari Rp 0.', 422);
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
                $akunPembayaranId,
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

            return $this->fail($pesanError, 422);
        }

        $pesanan->refresh()->load([
            'cabang',
            'meja',
            'kasir',
            'promo',
            'detailPesanan.menu',
            'pembayaran.akunPembayaran',
            'pembayaran.kasir',
        ]);

        return $this->ok($pesanan, 'Pembayaran berhasil dikonfirmasi dan tiket dapur telah diterbitkan.');
    }

    public function cancelOrder(Request $request, Pesanan $pesanan)
    {
        $user = $request->user();
        if ((int) $pesanan->cabang_id !== (int) $user->cabang_id) {
            return $this->fail('Anda tidak memiliki akses ke pesanan cabang lain.', 403);
        }

        $validator = Validator::make($request->all(), [
            'alasan' => ['required', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            return $this->fail('Alasan pembatalan wajib diisi.', 422, $validator->errors());
        }

        $validated = $validator->validated();

        try {
            DB::statement('CALL sp_batalkan_pesanan(?, ?, ?)', [
                $pesanan->id,
                $user->id,
                $validated['alasan'],
            ]);
        } catch (QueryException $e) {
            $pesanError = $e->errorInfo[2] ?? 'Gagal membatalkan pesanan.';

            return $this->fail($pesanError, 422);
        }

        return $this->ok($pesanan->fresh(), 'Pesanan '.$pesanan->no_pesanan.' berhasil dibatalkan.');
    }

    public function receipt(Request $request, Pesanan $pesanan)
    {
        if ((int) $pesanan->cabang_id !== (int) $request->user()->cabang_id) {
            return $this->fail('Anda tidak memiliki akses ke pesanan cabang lain.', 403);
        }

        $pesanan->load([
            'cabang',
            'meja',
            'kasir',
            'promo',
            'detailPesanan.menu',
            'pembayaran.akunPembayaran',
            'pembayaran.kasir',
        ]);

        if (! $pesanan->pembayaran) {
            return $this->fail('Pesanan ini belum memiliki data pembayaran lunas.', 422);
        }

        return $this->ok($pesanan, 'Data struk pembayaran berhasil diambil.');
    }
}