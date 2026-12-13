<?php

namespace Database\Seeders;

use App\Models\AkunPembayaran;
use App\Models\KategoriMenu;
use App\Models\Menu;
use App\Models\Promo;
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

        $kategoriPaket = KategoriMenu::updateOrCreate(
            ['nama_kategori' => 'Paket'],
            ['urutan' => 4]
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
            [
                'kategori_id' => $kategoriPaket->id,
                'nama_menu' => 'Paket Nongkrong Pagi',
                'deskripsi' => 'Kopi Tubruk Robusta / Es Teh Melati + Roti Bakar Cokelat Keju',
                'harga' => 18000,
                'tersedia' => true,
                'aktif' => true,
            ],
            [
                'kategori_id' => $kategoriPaket->id,
                'nama_menu' => 'Paket Kenyang Hemat',
                'deskripsi' => 'Nasi Goreng Warkop Soeharto + Es Teh Melati Jumbo',
                'harga' => 22000,
                'tersedia' => true,
                'aktif' => true,
            ],
            [
                'kategori_id' => $kategoriPaket->id,
                'nama_menu' => 'Paket Mabar Malam',
                'deskripsi' => 'Indomie Goreng Telur Spesial + Es Kopi Susu Soeharto',
                'harga' => 24000,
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

        Promo::updateOrCreate(
            ['kode_promo' => 'PELAJAR15'],
            [
                'nama_promo' => 'Promo Pelajar Pagi-Sore',
                'jenis_promo' => 'pelajar',
                'tipe_diskon' => 'persen',
                'nilai_diskon' => 15,
                'minimal_belanja' => 15000,
                'maksimal_diskon' => 10000,
                'jam_mulai' => '07:00:00',
                'jam_selesai' => '17:00:00',
                'tanggal_mulai' => null,
                'tanggal_selesai' => null,
                'wajib_verifikasi_kasir' => true,
                'aktif' => true,
                'keterangan' => 'Diskon 15% khusus pelajar/mahasiswa dengan menunjukkan kartu pelajar aktif di kasir.',
            ]
        );

        Promo::updateOrCreate(
            ['kode_promo' => 'SEASONHEMAT'],
            [
                'nama_promo' => 'Promo Spesial Musiman',
                'jenis_promo' => 'season',
                'tipe_diskon' => 'nominal',
                'nilai_diskon' => 5000,
                'minimal_belanja' => 30000,
                'maksimal_diskon' => null,
                'jam_mulai' => null,
                'jam_selesai' => null,
                'tanggal_mulai' => now()->subDays(3)->toDateString(),
                'tanggal_selesai' => now()->addDays(14)->toDateString(),
                'wajib_verifikasi_kasir' => false,
                'aktif' => true,
                'keterangan' => 'Potongan langsung Rp 5.000 untuk transaksi minimal Rp 30.000 selama periode promo.',
            ]
        );
    }
}