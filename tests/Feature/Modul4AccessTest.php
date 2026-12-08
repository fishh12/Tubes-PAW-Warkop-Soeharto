<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class Modul4AccessTest extends TestCase
{
    public function test_guest_cannot_access_modul4_routes(): void
    {
        $this->get('/shift')->assertRedirect('/login');
        $this->get('/stok/supplier')->assertRedirect('/login');
        $this->get('/laporan')->assertRedirect('/login');
    }

    public function test_owner_cannot_open_shift(): void
    {
        $owner = new User([
            'nama' => 'Owner Test',
            'username' => 'owner-test',
            'role' => 'owner',
            'aktif' => true,
            'cabang_id' => null,
        ]);
        $owner->id = 1;

        $this->actingAs($owner)
            ->get('/shift/create')
            ->assertForbidden();
    }

    public function test_dapur_barista_cannot_access_shift(): void
    {
        $barista = new User([
            'nama' => 'Barista Test',
            'username' => 'barista-test',
            'role' => 'dapur_barista',
            'aktif' => true,
            'cabang_id' => 1,
        ]);
        $barista->id = 2;

        $this->actingAs($barista)
            ->get('/shift')
            ->assertForbidden();
    }

    public function test_negative_modal_awal_is_rejected_before_database_write(): void
    {
        $cashier = new User([
            'nama' => 'Kasir Test',
            'username' => 'kasir-test',
            'role' => 'kasir',
            'aktif' => true,
            'cabang_id' => 1,
        ]);
        $cashier->id = 3;

        $this->actingAs($cashier)
            ->from('/shift/create')
            ->post('/shift', [
                'modal_awal' => -100,
                'catatan' => 'Uji nominal negatif',
            ])
            ->assertRedirect('/shift/create')
            ->assertSessionHasErrors('modal_awal');
    }
}
