<?php

namespace Database\Seeders;

use App\Models\Bahan;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class BahanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Bahan::create([
            'kode_bahan' => 'BHN-001',
            'nama_bahan' => 'Kopi',
            'satuan_dasar' => 'g',
            'stok' => 1000,
            'batas_minimum' => 100,
            'harga_bahan' => 50000,
        ]);

        Bahan::create([
            'kode_bahan' => 'BHN-002',
            'nama_bahan' => 'Gula',
            'satuan_dasar' => 'g',
            'stok' => 500,
            'batas_minimum' => 50,
            'harga_bahan' => 10000,
        ]);

        Bahan::create([
            'kode_bahan' => 'BHN-003',
            'nama_bahan' => 'Susu',
            'satuan_dasar' => 'ml',
            'stok' => 2000,
            'batas_minimum' => 200,
            'harga_bahan' => 15000,
        ]);

        Bahan::create([
            'kode_bahan' => 'BHN-004',
            'nama_bahan' => 'roti tawar',
            'satuan_dasar' => 'pcs',
            'stok' => 300,
            'batas_minimum' => 30,
            'harga_bahan' => 20000,
        ]);
    }
}
