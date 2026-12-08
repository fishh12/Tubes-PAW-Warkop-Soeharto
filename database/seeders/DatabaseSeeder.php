<?php

namespace Database\Seeders;

use App\Models\AkunPembayaran;
use App\Models\Menu;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['username' => 'owner'],
            [
                'cabang_id' => null,
                'nama' => 'Owner Warkop Soeharto',
                'password' => Hash::make('password123'),
                'role' => 'owner',
                'aktif' => true,
            ]
        );

        User::updateOrCreate(
            ['username' => 'kasir1'],
            [
                'cabang_id' => 1,
                'nama' => 'Kasir Gelora Indah',
                'password' => Hash::make('password123'),
                'role' => 'kasir',
                'aktif' => true,
            ]
        );

        User::updateOrCreate(
            ['username' => 'dapur1'],
            [
                'cabang_id' => 1,
                'nama' => 'Dapur & Barista 1',
                'password' => Hash::make('password123'),
                'role' => 'dapur_barista',
                'aktif' => true,
            ]
        );

        AkunPembayaran::updateOrCreate(
            ['cabang_id' => 1, 'nama_merchant' => 'Warkop Soeharto Gelora Indah'],
            [
                'metode' => 'qris_statis',
                'gambar_qris' => 'qris/qris-warkop-soeharto.png',
                'aktif' => true,
            ]
        );

        $daftarMenu = [
            [
                'kategori_id' => 1,
                'nama_menu' => 'Indomie Goreng Telur Spesial',
                'deskripsi' => 'Indomie goreng dengan telur mata sapi dan sayuran segar',
                'harga' => 12000,
                'tersedia' => true,
                'aktif' => true,
            ],
            [
                'kategori_id' => 1,
                'nama_menu' => 'Nasi Goreng Warkop Soeharto',
                'deskripsi' => 'Nasi goreng kampung bumbu rempah khas dengan kerupuk',
                'harga' => 15000,
                'tersedia' => true,
                'aktif' => true,
            ],
            [
                'kategori_id' => 2,
                'nama_menu' => 'Kopi Tubruk Robusta',
                'deskripsi' => 'Kopi hitam robusta pilihan diseduh panas',
                'harga' => 7000,
                'tersedia' => true,
                'aktif' => true,
            ],
            [
                'kategori_id' => 2,
                'nama_menu' => 'Es Kopi Susu Soeharto',
                'deskripsi' => 'Perpaduan kopi robusta dan susu kental manis dingin',
                'harga' => 10000,
                'tersedia' => true,
                'aktif' => true,
            ],
            [
                'kategori_id' => 2,
                'nama_menu' => 'Es Teh Melati',
                'deskripsi' => 'Teh tubruk melati segar dengan es batu',
                'harga' => 5000,
                'tersedia' => true,
                'aktif' => true,
            ],
            [
                'kategori_id' => 3,
                'nama_menu' => 'Tempe Mendoan Hangat',
                'deskripsi' => 'Tempe mendoan khas Banyumas disajikan dengan sambal kecap',
                'harga' => 8000,
                'tersedia' => true,
                'aktif' => true,
            ],
        ];

        foreach ($daftarMenu as $item) {
            Menu::updateOrCreate(
                ['nama_menu' => $item['nama_menu']],
                $item
            );
        }
    }
}