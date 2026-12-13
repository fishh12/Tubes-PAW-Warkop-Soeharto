<?php

namespace App\Http\Controllers\Api\Modul3;

use App\Http\Controllers\Controller;
use App\Models\TiketDapur;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class TiketDapurApiController extends Controller
{
    use ApiResponse;

    // GET /api/v1/tiket-dapur (All Data antrean dapur)
    public function index(): JsonResponse
    {
        $data = DB::table('v_antrean_dapur')->get();

        return $this->ok($data, 'Daftar antrean tiket dapur berhasil diambil.');
    }

    // GET /api/v1/tiket-dapur/{id} (Data Spesifik 1 tiket dapur)
    public function show($id): JsonResponse
    {
        $tiket = TiketDapur::find($id);

        if (! $tiket) {
            return $this->fail('Tiket dapur tidak ditemukan.', 404);
        }

        return $this->ok($tiket, 'Detail tiket dapur berhasil diambil.');
    }

    // GET /api/v1/layar-antrean (All Data layar antrean pelanggan)
    public function layarPelanggan(): JsonResponse
    {
        $data = DB::table('v_layar_antrean_pelanggan')->get();

        return $this->ok($data, 'Data layar antrean pelanggan berhasil diambil.');
    }
}