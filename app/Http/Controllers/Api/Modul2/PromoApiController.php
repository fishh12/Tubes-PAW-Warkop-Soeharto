<?php

namespace App\Http\Controllers\Api\Modul2;

use App\Http\Controllers\Controller;
use App\Models\Promo;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PromoApiController extends Controller
{
    use ApiResponse;

    public function index(Request $request)
    {
        $query = Promo::orderByDesc('aktif')
            ->orderBy('jenis_promo')
            ->orderBy('nama_promo');

        if ($request->filled('jenis_promo')) {
            $query->where('jenis_promo', $request->input('jenis_promo'));
        }

        if ($request->has('aktif')) {
            $query->where('aktif', $request->boolean('aktif'));
        }

        $promoList = $query->get();

        if ($request->boolean('berlaku_sekarang')) {
            $promoList = $promoList
                ->filter(fn (Promo $p) => $p->isBerlakuSaat(now()))
                ->values();
        }

        return $this->ok($promoList, 'Daftar promo dan diskon berhasil diambil.');
    }

    public function store(Request $request)
    {
        $validator = $this->makeValidator($request);
        if ($validator->fails()) {
            return $this->fail('Validasi promo gagal.', 422, $validator->errors());
        }

        $payload = $this->preparePayload($request, $validator->validated(), true);
        $promo = Promo::create($payload);

        return $this->ok(
            $promo,
            'Promo "' . $promo->nama_promo . '" berhasil ditambahkan.',
            201
        );
    }

    public function show(Promo $promo)
    {
        return $this->ok($promo, 'Detail promo berhasil diambil.');
    }

    public function update(Request $request, Promo $promo)
    {
        $validator = $this->makeValidator($request);
        if ($validator->fails()) {
            return $this->fail('Validasi pembaruan promo gagal.', 422, $validator->errors());
        }

        $payload = $this->preparePayload($request, $validator->validated(), false, (bool) $promo->aktif);
        $promo->update($payload);

        return $this->ok(
            $promo->fresh(),
            'Promo "' . $promo->nama_promo . '" berhasil diperbarui.'
        );
    }

    public function toggle(Promo $promo)
    {
        $promo->update([
            'aktif' => ! $promo->aktif,
        ]);

        $statusText = $promo->aktif ? 'diaktifkan' : 'dinonaktifkan';

        return $this->ok(
            $promo->fresh(),
            'Promo "' . $promo->nama_promo . '" berhasil ' . $statusText . '.'
        );
    }

    public function destroy(Promo $promo)
    {
        if ($promo->pesanan()->exists()) {
            $promo->update(['aktif' => false]);

            return $this->ok(
                $promo->fresh(),
                'Promo sudah pernah dipakai pada transaksi sehingga otomatis dinonaktifkan (tidak dihapus permanen).'
            );
        }

        $nama = $promo->nama_promo;
        $promo->delete();

        return $this->ok(null, 'Promo "' . $nama . '" berhasil dihapus.');
    }

    private function makeValidator(Request $request)
    {
        return Validator::make($request->all(), [
            'nama_promo'       => ['required', 'string', 'max:100'],
            'kode_promo'       => ['nullable', 'string', 'max:30'],
            'jenis_promo'      => ['required', 'in:umum,pelajar,musiman'],
            'tipe_diskon'      => ['required', 'in:persen,nominal'],
            'nilai_diskon'     => ['required', 'numeric', 'min:1'],
            'minimal_belanja'  => ['nullable', 'numeric', 'min:0'],
            'maksimal_diskon'  => ['nullable', 'numeric', 'min:0'],
            'tanggal_mulai'    => ['nullable', 'date'],
            'tanggal_selesai'  => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'jam_mulai'        => ['nullable', 'date_format:H:i'],
            'jam_selesai'      => ['nullable', 'date_format:H:i'],
            'syarat_ketentuan' => ['nullable', 'string', 'max:500'],
            'aktif'            => ['nullable', 'boolean'],
        ]);
    }

    private function preparePayload(Request $request, array $data, bool $isCreate, bool $currentAktif = true): array
    {
        if ($data['tipe_diskon'] === 'persen' && $data['nilai_diskon'] > 100) {
            $data['nilai_diskon'] = 100;
        }

        $data['minimal_belanja'] = $data['minimal_belanja'] ?? 0;
        $data['aktif'] = $request->has('aktif')
            ? $request->boolean('aktif')
            : ($isCreate ? true : $currentAktif);

        $fillable = (new Promo())->getFillable();

        return empty($fillable)
            ? $data
            : array_intersect_key($data, array_flip($fillable));
    }
}