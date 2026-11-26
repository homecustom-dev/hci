<?php

namespace Database\Seeders;

use App\Models\FinanceCategory;
use Illuminate\Database\Seeder;

class FinanceCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            // =========================
            // PEMASUKAN
            // =========================
            [
                'code' => 'PENJUALAN',
                'name' => 'Penjualan Produk',
                'type' => 'income',
                'description' => 'Pendapatan dari penjualan produk dan merchandise custom.',
            ],
            [
                'code' => 'PENDAPATAN_JASA',
                'name' => 'Pendapatan Jasa',
                'type' => 'income',
                'description' => 'Pendapatan dari jasa produksi, desain, printing, dan jasa lainnya.',
            ],
            [
                'code' => 'PENDAPATAN_LAIN',
                'name' => 'Pendapatan Lain-lain',
                'type' => 'income',
                'description' => 'Pendapatan selain penjualan dan jasa utama.',
            ],
            [
                'code' => 'PIUTANG_DITERIMA',
                'name' => 'Penerimaan Piutang',
                'type' => 'income',
                'description' => 'Penerimaan pembayaran dari piutang pelanggan.',
            ],
            [
                'code' => 'INCOME_LAIN',
                'name' => 'Pemasukan Lainnya',
                'type' => 'income',
                'description' => 'Pemasukan lainnya yang tidak masuk kategori utama.',
            ],

            // =========================
            // PENGELUARAN
            // =========================
            [
                'code' => 'BAHAN_BAKU',
                'name' => 'Bahan Baku',
                'type' => 'expense',
                'description' => 'Pembelian bahan baku untuk kebutuhan produksi.',
            ],
            [
                'code' => 'BIAYA_PRODUKSI',
                'name' => 'Biaya Produksi',
                'type' => 'expense',
                'description' => 'Biaya yang berkaitan langsung dengan proses produksi.',
            ],
            [
                'code' => 'GAJI',
                'name' => 'Gaji Karyawan',
                'type' => 'expense',
                'description' => 'Pembayaran gaji karyawan.',
            ],
            [
                'code' => 'TUNJANGAN',
                'name' => 'Tunjangan Karyawan',
                'type' => 'expense',
                'description' => 'Pembayaran tunjangan, insentif, dan fasilitas karyawan.',
            ],
            [
                'code' => 'KASBON',
                'name' => 'Kasbon Karyawan',
                'type' => 'expense',
                'description' => 'Pencairan kasbon atau uang muka kepada karyawan.',
            ],
            [
                'code' => 'TRANSPORTASI',
                'name' => 'Transportasi',
                'type' => 'expense',
                'description' => 'Biaya transportasi, perjalanan, dan uang transport.',
            ],
            [
                'code' => 'PENGIRIMAN',
                'name' => 'Pengiriman & Ekspedisi',
                'type' => 'expense',
                'description' => 'Biaya pengiriman barang dan jasa ekspedisi.',
            ],
            [
                'code' => 'OPERASIONAL',
                'name' => 'Operasional Kantor',
                'type' => 'expense',
                'description' => 'Pengeluaran rutin untuk kebutuhan operasional kantor.',
            ],
            [
                'code' => 'ATK',
                'name' => 'ATK & Perlengkapan',
                'type' => 'expense',
                'description' => 'Pembelian alat tulis kantor dan perlengkapan kerja.',
            ],
            [
                'code' => 'LISTRIK',
                'name' => 'Listrik',
                'type' => 'expense',
                'description' => 'Pembayaran listrik dan kebutuhan energi.',
            ],
            [
                'code' => 'INTERNET',
                'name' => 'Internet & Komunikasi',
                'type' => 'expense',
                'description' => 'Biaya internet, telepon, pulsa, dan komunikasi.',
            ],
            [
                'code' => 'SEWA',
                'name' => 'Sewa Tempat',
                'type' => 'expense',
                'description' => 'Biaya sewa kantor, cabang, gudang, atau tempat usaha.',
            ],
            [
                'code' => 'MARKETING',
                'name' => 'Marketing & Promosi',
                'type' => 'expense',
                'description' => 'Biaya iklan, promosi, marketplace, konten, dan pemasaran.',
            ],
            [
                'code' => 'PERBAIKAN',
                'name' => 'Perbaikan & Maintenance',
                'type' => 'expense',
                'description' => 'Biaya perbaikan dan pemeliharaan aset atau fasilitas.',
            ],
            [
                'code' => 'PAJAK',
                'name' => 'Pajak & Retribusi',
                'type' => 'expense',
                'description' => 'Pembayaran pajak, retribusi, dan kewajiban terkait usaha.',
            ],
            [
                'code' => 'KERUGIAN',
                'name' => 'Kerugian',
                'type' => 'expense',
                'description' => 'Pengeluaran akibat kerugian usaha yang telah diverifikasi.',
            ],
            [
                'code' => 'EXPENSE_LAIN',
                'name' => 'Pengeluaran Lainnya',
                'type' => 'expense',
                'description' => 'Pengeluaran lainnya yang tidak masuk kategori utama.',
            ],
        ];

        foreach ($categories as $category) {
            FinanceCategory::updateOrCreate(
                [
                    'code' => $category['code'],
                ],
                [
                    'name' => $category['name'],
                    'type' => $category['type'],
                    'description' => $category['description'],
                    'is_active' => true,
                ]
            );
        }
    }
}