<?php

namespace Tests\Feature\Api;

use App\Models\BahanBaku;
use App\Models\Meja;
use App\Models\Menu;
use App\Models\ShiftKasir;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Modul2ApiTest extends TestCase
{
    use DatabaseTransactions;

    public function createApplication()
    {
        $app = parent::createApplication();

        $envPath = base_path('.env');
        $dbName = null;

        if (file_exists($envPath)) {
            foreach (file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                if (str_starts_with(trim($line), 'DB_DATABASE=')) {
                    $dbName = trim(explode('=', $line, 2)[1], " \t\n\r\0\x0B\"'");
                    break;
                }
            }
        }

        if ($dbName && $dbName !== ':memory:') {
            $app['config']->set('database.default', 'mysql');
            $app['config']->set('database.connections.mysql.database', $dbName);
        }

        return $app;
    }

    public function test_pelanggan_dapat_melihat_katalog_dan_checkout_order_qr(): void
    {
        $meja = Meja::where('aktif', true)->first();
        $menu = Menu::where('aktif', true)->where('tersedia', true)->first();

        if (! $meja || ! $menu) {
            $this->markTestSkipped('Data meja atau menu aktif belum tersedia di database.');
        }

        $this->getJson("/api/v1/order/{$meja->kode_qr}")
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.meja.kode_qr', $meja->kode_qr);

        $checkoutRes = $this->postJson("/api/v1/order/{$meja->kode_qr}/checkout", [
            'nama_pelanggan' => 'Budi Santoso',
            'catatan' => 'Es sedikit',
            'items' => [
                [
                    'menu_id' => $menu->id,
                    'jumlah' => 2,
                    'catatan_item' => 'Manis sedang',
                ],
            ],
        ]);

        $checkoutRes->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.pesanan.nama_pelanggan', 'Budi Santoso');

        $noPesanan = $checkoutRes->json('data.pesanan.no_pesanan');

        $this->getJson("/api/v1/order/{$meja->kode_qr}/status/{$noPesanan}")
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.ringkasan.no_pesanan', $noPesanan);
    }

    public function test_kasir_dapat_mengakses_pos_denah_meja_dan_konfirmasi_pembayaran(): void
    {
        $kasir = User::where('role', 'kasir')->first();
        $menu = Menu::where('aktif', true)->where('tersedia', true)->first();

        if (! $kasir || ! $menu) {
            $this->markTestSkipped('Akun kasir atau menu aktif belum tersedia di database.');
        }

        Sanctum::actingAs($kasir);

        $this->getJson('/api/v1/kasir/dashboard')
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->getJson('/api/v1/kasir/denah-meja')
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $orderRes = $this->postJson('/api/v1/kasir/pesanan', [
            'nama_pelanggan' => 'Pelanggan Walk-in Test',
            'items' => [
                [
                    'menu_id' => $menu->id,
                    'jumlah' => 1,
                ],
            ],
        ]);

        $orderRes->assertStatus(201)
            ->assertJsonPath('success', true);

        $pesananId = $orderRes->json('data.id');

        $this->getJson("/api/v1/kasir/pesanan/{$pesananId}")
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $shiftAktif = ShiftKasir::where('cabang_id', $kasir->cabang_id)
            ->where('status', 'buka')
            ->first();

        if ($shiftAktif) {
            $totalBayar = max(100000, (float) $menu->harga * 2);

            $this->postJson("/api/v1/kasir/pesanan/{$pesananId}/bayar", [
                'metode' => 'tunai',
                'jumlah_bayar' => $totalBayar,
            ])
                ->assertStatus(200)
                ->assertJsonPath('success', true);

            $this->getJson("/api/v1/kasir/pesanan/{$pesananId}/struk")
                ->assertStatus(200)
                ->assertJsonPath('success', true);
        }
    }

    public function test_owner_dapat_mengelola_promo_dan_resep_menu(): void
    {
        $owner = User::where('role', 'owner')->first();
        $menu = Menu::where('aktif', true)->first();
        $bahan = BahanBaku::where('aktif', true)->first();

        if (! $owner) {
            $this->markTestSkipped('Akun owner belum tersedia di database.');
        }

        Sanctum::actingAs($owner);

        // 1. Uji CRUD & Toggle Promo
        $promoRes = $this->postJson('/api/v1/owner/promo', [
            'nama_promo' => 'Promo Uji API',
            'kode_promo' => 'UJIAPI' . random_int(100, 999),
            'jenis_promo' => 'umum',
            'tipe_diskon' => 'persen',
            'nilai_diskon' => 10,
            'minimal_belanja' => 15000,
        ]);

        $promoRes->assertStatus(201)
            ->assertJsonPath('success', true);

        $promoId = $promoRes->json('data.id');

        $this->patchJson("/api/v1/owner/promo/{$promoId}/toggle")
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->deleteJson("/api/v1/owner/promo/{$promoId}")
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        // 2. Uji Resep & Komposisi Menu
        $this->getJson('/api/v1/stok/resep-menu')
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        if ($menu && $bahan) {
            $resepRes = $this->postJson("/api/v1/stok/resep-menu/{$menu->id}", [
                'bahan_baku_id' => $bahan->id,
                'jumlah_pakai' => 0.05,
            ]);

            $resepRes->assertStatus(201)
                ->assertJsonPath('success', true);

            $resepId = $resepRes->json('data.id');

            $this->deleteJson("/api/v1/stok/resep-menu/{$menu->id}/{$resepId}")
                ->assertStatus(200)
                ->assertJsonPath('success', true);
        }
    }

    public function test_kasir_tidak_dapat_mengakses_endpoint_owner_dan_resep(): void
    {
        $kasir = User::where('role', 'kasir')->first();
        if (! $kasir) {
            $this->markTestSkipped('Akun kasir belum tersedia di database.');
        }

        Sanctum::actingAs($kasir);

        $this->getJson('/api/v1/owner/promo')->assertStatus(403);
        $this->getJson('/api/v1/stok/resep-menu')->assertStatus(403);
    }
}