<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $path = storage_path('app/imports/seed_stok_demo.csv');

        if (! file_exists($path)) {
            throw new RuntimeException('File seed_stok_demo.csv tidak ditemukan.');
        }

        $file = fopen($path, 'r');

        if ($file === false) {
            throw new RuntimeException('File seed_stok_demo.csv gagal dibuka.');
        }

        try {
            $header = fgetcsv($file);

            if ($header !== ['nama_bahan', 'jumlah', 'satuan']) {
                throw new RuntimeException('Format header seed_stok_demo.csv tidak sesuai.');
            }

            DB::transaction(function () use ($file) {
                while (($row = fgetcsv($file)) !== false) {
                    if (count($row) !== 3) {
                        throw new RuntimeException('Jumlah kolom CSV tidak sesuai.');
                    }

                    [$namaBahan, $jumlah, $satuan] = array_map('trim', $row);

                    if (
                        $namaBahan === '' ||
                        ! is_numeric($jumlah) ||
                        (float) $jumlah < 0
                    ) {
                        throw new RuntimeException("Data stok {$namaBahan} tidak valid.");
                    }

                    $satuan = strtolower($satuan);

                    $konversi = match ($satuan) {
                        'kg' => ['faktor' => 1000, 'dasar' => 'g'],
                        'liter' => ['faktor' => 1000, 'dasar' => 'ml'],
                        'g', 'ml', 'pcs' => ['faktor' => 1, 'dasar' => $satuan],
                        default => null,
                    };

                    if ($konversi === null) {
                        throw new RuntimeException("Satuan {$satuan} tidak dikenal.");
                    }

                    $bahan = DB::table('bahans')
                        ->where('nama_bahan', $namaBahan)
                        ->lockForUpdate()
                        ->first();

                    if (! $bahan) {
                        throw new RuntimeException("Bahan {$namaBahan} tidak ditemukan.");
                    }

                    if ($bahan->satuan_dasar !== $konversi['dasar']) {
                        throw new RuntimeException(
                            "Satuan {$satuan} tidak cocok dengan bahan {$namaBahan}."
                        );
                    }

                    $stokDasar = (float) $jumlah * $konversi['faktor'];

                    DB::table('bahans')
                        ->where('id', $bahan->id)
                        ->update([
                            'stok' => $stokDasar,
                            'updated_at' => now(),
                        ]);

                    $this->command->info(
                        "{$namaBahan}: stok demo diatur menjadi {$stokDasar} {$konversi['dasar']}."
                    );
                }
            });
        } finally {
            fclose($file);
        }
    }
}
