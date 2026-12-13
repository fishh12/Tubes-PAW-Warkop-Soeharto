<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Tests\TestCase;

class Modul4ApiTest extends TestCase
{
    public function test_guest_receives_json_unauthorized_for_modul4_api(): void
    {
        $this->getJson('/api/v1/modul4/suppliers')
            ->assertUnauthorized()
            ->assertJsonStructure(['message']);
    }

    public function test_role_without_stock_access_is_forbidden(): void
    {
        $kasir = $this->user('kasir');

        $this->actingAs($kasir, 'sanctum')
            ->getJson('/api/v1/modul4/suppliers')
            ->assertForbidden();
    }

    public function test_inactive_user_receives_json_forbidden_response(): void
    {
        $owner = $this->user('owner', false);

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/v1/modul4/suppliers')
            ->assertForbidden()
            ->assertJsonPath('success', false);
    }

    public function test_invalid_shift_amount_returns_json_validation_errors(): void
    {
        $kasir = $this->user('kasir');

        $this->actingAs($kasir, 'sanctum')
            ->postJson('/api/v1/modul4/shifts', ['modal_awal' => -100])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('modal_awal');
    }

    private function user(string $role, bool $active = true): User
    {
        $user = new User([
            'nama' => 'API Test',
            'username' => 'api-test-'.$role,
            'role' => $role,
            'aktif' => $active,
            'cabang_id' => $role === 'owner' ? null : 1,
        ]);
        $user->id = 1;

        return $user;
    }
}
