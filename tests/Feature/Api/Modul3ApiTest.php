<?php

namespace Tests\Feature\Api;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Modul3ApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Paksa pengujian memakai koneksi MySQL warkop_soeharto (bukan sqlite :memory:)
        Config::set('database.default', 'mysql');
        Config::set('database.connections.mysql.database', 'warkop_soeharto');
        DB::purge('mysql');
    }

    public function test_dapat_mengambil_semua_data_antrean_tiket_dapur(): void
    {
        $response = $this->getJson('/api/v1/tiket-dapur');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'data',
            ]);
    }

    public function test_dapat_mengambil_detail_tiket_dapur_spesifik(): void
    {
        $tiket = DB::table('tiket_dapur')->first();

        if (! $tiket) {
            $this->markTestSkipped('Belum ada data di tabel tiket_dapur untuk pengujian detail.');
        }

        $id = $tiket->id ?? $tiket->id_tiket ?? null;

        $response = $this->getJson("/api/v1/tiket-dapur/{$id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'data',
            ]);
    }

    public function test_mengembalikan_404_jika_tiket_dapur_tidak_ditemukan(): void
    {
        $response = $this->getJson('/api/v1/tiket-dapur/999999');

        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
            ]);
    }

    public function test_dapat_mengambil_data_layar_antrean_pelanggan(): void
    {
        $response = $this->getJson('/api/v1/layar-antrean');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'data',
            ]);
    }
}