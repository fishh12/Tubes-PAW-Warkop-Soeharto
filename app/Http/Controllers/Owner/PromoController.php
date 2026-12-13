<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Promo;
use Illuminate\Http\Request;

class PromoController extends Controller
{
    public function index()
    {
        $promoList = Promo::orderByDesc('aktif')
            ->orderBy('jenis_promo')
            ->orderBy('nama_promo')
            ->get();

        return view('owner.promo.index', compact('promoList'));
    }

    public function store(Request $request)
    {
        $validated = $this->validatePromo($request);
        $payload = $this->filterFillable($validated);

        Promo::create($payload);

        return redirect()
            ->route('owner.promo.index')
            ->with('success', 'Promo "' . $validated['nama_promo'] . '" berhasil ditambahkan.');
    }

    public function update(Request $request, Promo $promo)
    {
        $validated = $this->validatePromo($request, $promo->id);
        $payload = $this->filterFillable($validated);

        $promo->update($payload);

        return redirect()
            ->route('owner.promo.index')
            ->with('success', 'Promo "' . $promo->nama_promo . '" berhasil diperbarui.');
    }

    public function toggle(Promo $promo)
    {
        $promo->update([
            'aktif' => ! $promo->aktif,
        ]);

        $statusText = $promo->aktif ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('owner.promo.index')
            ->with('success', 'Promo "' . $promo->nama_promo . '" berhasil ' . $statusText . '.');
    }

    public function destroy(Promo $promo)
    {
        if ($promo->pesanan()->exists()) {
            $promo->update(['aktif' => false]);

            return redirect()
                ->route('owner.promo.index')
                ->with('success', 'Promo sudah pernah dipakai pada transaksi sehingga otomatis dinonaktifkan (tidak dihapus permanen).');
        }

        $nama = $promo->nama_promo;
        $promo->delete();

        return redirect()
            ->route('owner.promo.index')
            ->with('success', 'Promo "' . $nama . '" berhasil dihapus.');
    }

    private function validatePromo(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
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
        ]);

        if ($data['tipe_diskon'] === 'persen' && $data['nilai_diskon'] > 100) {
            $data['nilai_diskon'] = 100;
        }

        $data['minimal_belanja'] = $data['minimal_belanja'] ?? 0;
        $data['aktif'] = $request->boolean('aktif', true);

        return $data;
    }

    private function filterFillable(array $data): array
    {
        $fillable = (new Promo())->getFillable();

        return empty($fillable)
            ? $data
            : array_intersect_key($data, array_flip($fillable));
    }
}