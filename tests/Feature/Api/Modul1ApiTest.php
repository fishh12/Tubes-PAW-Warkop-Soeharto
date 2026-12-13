<?php

namespace Tests\Feature\Api;

use App\Models\Cabang;
use App\Models\KategoriMenu;
use App\Models\Menu;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class Modul1ApiTest extends TestCase
{
    use DatabaseTransactions;

    private function makeCabang(): Cabang
    {
        $kode = 'T' . strtoupper(Str::random(5));

        return Cabang::create([
            'kode_cabang' => $kode,
            'nama_cabang' => 'Cabang Test ' . $kode,
            'alamat' => 'Purwokerto',
            'aktif' => true,
        ]);
    }

    private function makeUser(string $role = 'owner', ?int $cabangId = null, bool $aktif = true): User
    {
        return User::create([
            'cabang_id' => $cabangId,
            'nama' => 'User Test ' . ucfirst($role),
            'username' => 'tst_' . strtolower(Str::random(8)),
            'password' => 'password123',
            'role' => $role,
            'aktif' => $aktif,
        ]);
    }

    private function makeToken(User $user): string
    {
        return $user->createToken('test-token')->plainTextToken;
    }

    public function test_auth_login_me_logout_and_errors(): void
    {
        $this->getJson('/api/v1/ping')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->getJson('/api/v1/me')->assertUnauthorized();

        $cabang = $this->makeCabang();
        $owner = $this->makeUser('owner', $cabang->id, true);
        $nonaktif = $this->makeUser('kasir', $cabang->id, false);

        $this->postJson('/api/v1/login', [
            'username' => $owner->username,
            'password' => 'salah-banget',
        ])->assertUnauthorized();

        $this->postJson('/api/v1/login', [
            'username' => $nonaktif->username,
            'password' => 'password123',
        ])->assertForbidden();

        $login = $this->postJson('/api/v1/login', [
            'username' => $owner->username,
            'password' => 'password123',
        ]);

        $login->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonMissingPath('data.user.password');

        $token = $login->json('data.token');

        $this->withToken($token)
            ->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.username', $owner->username);

        $this->withToken($token)
            ->postJson('/api/v1/logout')
            ->assertOk();

        // Bersihkan cache guard agar request berikutnya benar-benar memvalidasi token ke DB
        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/v1/me')
            ->assertUnauthorized();
    }

    public function test_non_owner_cannot_mutate_master_data(): void
    {
        $cabang = $this->makeCabang();
        $kasir = $this->makeUser('kasir', $cabang->id);
        $token = $this->makeToken($kasir);

        $this->withToken($token)->postJson('/api/v1/cabang', [])->assertForbidden();
        $this->withToken($token)->getJson('/api/v1/users')->assertForbidden();
        $this->withToken($token)->postJson('/api/v1/kategori-menu', [])->assertForbidden();
        $this->withToken($token)->postJson('/api/v1/meja', [])->assertForbidden();
        $this->withToken($token)->postJson('/api/v1/menu', [])->assertForbidden();
    }

    public function test_cabang_crud_and_validation(): void
    {
        $owner = $this->makeUser('owner');
        $token = $this->makeToken($owner);

        $this->withToken($token)->postJson('/api/v1/cabang', [])->assertUnprocessable();
        $this->withToken($token)->getJson('/api/v1/cabang/999999')->assertNotFound();

        $kode = 'C' . strtoupper(Str::random(5));

        $create = $this->withToken($token)->postJson('/api/v1/cabang', [
            'kode_cabang' => $kode,
            'nama_cabang' => 'Cabang Baru',
            'alamat' => 'Jl. Jenderal Soedirman',
            'aktif' => true,
        ]);

        $create->assertCreated()->assertJsonPath('data.kode_cabang', $kode);
        $id = $create->json('data.id');

        $this->withToken($token)->getJson('/api/v1/cabang')->assertOk();
        $this->withToken($token)->getJson("/api/v1/cabang/{$id}")->assertOk();

        $this->withToken($token)->putJson("/api/v1/cabang/{$id}", [
            'nama_cabang' => 'Cabang Diperbarui',
        ])->assertOk()->assertJsonPath('data.nama_cabang', 'Cabang Diperbarui');

        $this->withToken($token)->deleteJson("/api/v1/cabang/{$id}")->assertOk();
    }

    public function test_users_crud_toggle_aktif_and_self_protection(): void
    {
        $cabang = $this->makeCabang();
        $owner = $this->makeUser('owner', $cabang->id);
        $token = $this->makeToken($owner);

        $username = 'ksr_' . strtolower(Str::random(6));

        $create = $this->withToken($token)->postJson('/api/v1/users', [
            'cabang_id' => $cabang->id,
            'nama' => 'Kasir Baru',
            'username' => $username,
            'password' => 'password123',
            'role' => 'kasir',
            'aktif' => true,
        ]);

        $create->assertCreated()->assertJsonMissingPath('data.password');
        $userId = $create->json('data.id');

        $this->withToken($token)->getJson('/api/v1/users')->assertOk();
        $this->withToken($token)->getJson("/api/v1/users/{$userId}")->assertOk();

        $this->withToken($token)->patchJson("/api/v1/users/{$userId}", [
            'role' => 'dapur_barista',
        ])->assertOk()->assertJsonPath('data.role', 'dapur_barista');

        $this->withToken($token)->patchJson("/api/v1/users/{$userId}/toggle-aktif")
            ->assertOk()
            ->assertJsonPath('data.aktif', false);

        $this->withToken($token)->patchJson("/api/v1/users/{$owner->id}/toggle-aktif")
            ->assertUnprocessable();

        $this->withToken($token)->deleteJson("/api/v1/users/{$owner->id}")
            ->assertUnprocessable();

        $this->withToken($token)->deleteJson("/api/v1/users/{$userId}")->assertOk();
    }

    public function test_kategori_menu_public_read_and_owner_crud(): void
    {
        $this->getJson('/api/v1/kategori-menu')->assertOk();

        $owner = $this->makeUser('owner');
        $token = $this->makeToken($owner);

        $create = $this->withToken($token)->postJson('/api/v1/kategori-menu', [
            'nama_kategori' => 'Kopi Test ' . Str::random(4),
            'urutan' => 10,
        ]);

        $create->assertCreated();
        $id = $create->json('data.id');

        $this->getJson("/api/v1/kategori-menu/{$id}")->assertOk();

        $this->withToken($token)->putJson("/api/v1/kategori-menu/{$id}", [
            'nama_kategori' => 'Kopi Update',
            'urutan' => 11,
        ])->assertOk()->assertJsonPath('data.nama_kategori', 'Kopi Update');

        $this->withToken($token)->deleteJson("/api/v1/kategori-menu/{$id}")->assertOk();
    }

    public function test_meja_crud_auto_qr_and_svg_endpoint(): void
    {
        $cabang = $this->makeCabang();
        $owner = $this->makeUser('owner', $cabang->id);
        $token = $this->makeToken($owner);

        $create = $this->withToken($token)->postJson('/api/v1/meja', [
            'cabang_id' => $cabang->id,
            'nomor_meja' => '99',
            'area' => 'indoor',
            'aktif' => true,
        ]);

        $expectedQr = "QR-{$cabang->kode_cabang}-99";
        $create->assertCreated()
            ->assertJsonPath('data.kode_qr', $expectedQr)
            ->assertJsonPath('data.area', 'indoor');

        $mejaId = $create->json('data.id');

        $this->withToken($token)->getJson("/api/v1/meja?cabang_id={$cabang->id}&area=indoor")->assertOk();
        $this->withToken($token)->getJson("/api/v1/meja/{$mejaId}")->assertOk();

        $qr = $this->withToken($token)->getJson("/api/v1/meja/{$mejaId}/qr");
        $qr->assertOk()->assertJsonPath('data.kode_qr', $expectedQr);
        $this->assertStringContainsString('data:image/svg+xml', (string) $qr->json('data.qr_svg_data_uri'));

        $this->withToken($token)->putJson("/api/v1/meja/{$mejaId}", [
            'area' => 'Outdoor',
        ])->assertOk()->assertJsonPath('data.area', 'outdoor');

        $this->withToken($token)->putJson("/api/v1/meja/{$mejaId}", [
            'area' => 'rooftop',
        ])->assertUnprocessable();

        $this->withToken($token)->deleteJson("/api/v1/meja/{$mejaId}")->assertOk();
    }

    public function test_menu_crud_with_photo_and_toggle_tersedia(): void
    {
        Storage::fake('public');

        $kategori = KategoriMenu::create([
            'nama_kategori' => 'Minuman Test ' . Str::random(4),
            'urutan' => 1,
        ]);

        $owner = $this->makeUser('owner');
        $token = $this->makeToken($owner);

        $file = UploadedFile::fake()->image('kopi-test.jpg', 200, 200);

        $create = $this->withToken($token)
            ->withHeaders(['Accept' => 'application/json'])
            ->post('/api/v1/menu', [
                'kategori_id' => $kategori->id,
                'nama_menu' => 'Kopi Susu Test',
                'deskripsi' => 'Uji API',
                'harga' => 15000,
                'foto' => $file,
                'tersedia' => 1,
                'aktif' => 1,
            ]);

        $create->assertCreated();
        $menuId = $create->json('data.id');
        $fotoPath = $create->json('data.foto_path');

        $this->assertNotNull($fotoPath);
        Storage::disk('public')->assertExists($fotoPath);

        $this->getJson("/api/v1/menu?kategori_id={$kategori->id}")->assertOk();
        $this->getJson("/api/v1/menu/{$menuId}")->assertOk();
        $this->getJson('/api/v1/menu/999999')->assertNotFound();

        $this->withToken($token)->patchJson("/api/v1/menu/{$menuId}", [
            'nama_menu' => 'Kopi Susu Update',
            'harga' => 18000,
        ])->assertOk()->assertJsonPath('data.nama_menu', 'Kopi Susu Update');

        $toggle = $this->withToken($token)->patchJson("/api/v1/menu/{$menuId}/toggle-tersedia");
        $toggle->assertOk();
        $this->assertFalse((bool) $toggle->json('data.tersedia'));

        $this->withToken($token)->deleteJson("/api/v1/menu/{$menuId}")->assertOk();
        Storage::disk('public')->assertMissing($fotoPath);
        $this->assertNull(Menu::find($menuId));
    }
}