<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class ImportBahanCsv extends Command
{
    protected $signature = 'app:import-bahan-csv';

    protected $description = 'Import data bahan dari CSV';

    public function handle(): int
    {
        $path = storage_path('app/imports/bahan.csv');

        if (! file_exists($path)) {
            $this->error('File bahan.csv tidak ditemukan.');

            return self::FAILURE;
        }

        $file = fopen($path, 'r');

        if ($file === false) {
            $this->error('File bahan.csv gagal dibuka.');

            return self::FAILURE;
        }

        try {
            $header = fgetcsv($file);

            $expectedHeader = [
                'kode',
                'nama_bahan',
                'stok_awal',
                'satuan',
                'harga_per_satuan',
            ];

            // Validasi header CSV.
            if ($header !== $expectedHeader) {
                $this->error('Format header CSV tidak sesuai.');

                return self::FAILURE;
            }

            $berhasil = 0;
            $dilewati = 0;
            $gagal = 0;
            $nomorBaris = 1;

            DB::transaction(function () use (
                $file,
                &$berhasil,
                &$dilewati,
                &$gagal,
                &$nomorBaris
            ) {
                while (($row = fgetcsv($file)) !== false) {
                    $nomorBaris++;

                    // Validasi jumlah kolom.
                    if (count($row) !== 5) {
                        $this->warn("Baris {$nomorBaris}: jumlah kolom tidak sesuai.");
                        $gagal++;

                        continue;
                    }

                    [$kode, $nama, $stok, $satuan, $harga] = $row;

                    $kode = trim($kode);
                    $nama = trim($nama);
                    $stok = trim($stok);
                    $satuan = strtolower(trim($satuan));
                    $harga = trim($harga);

                    // Validasi data wajib dan angka.
                    if (
                        $kode === '' ||
                        $nama === '' ||
                        $stok === '' ||
                        $harga === '' ||
                        ! is_numeric($stok) ||
                        ! is_numeric($harga) ||
                        ! is_finite((float) $stok) ||
                        ! is_finite((float) $harga) ||
                        (float) $stok < 0 ||
                        (float) $harga < 0
                    ) {
                        $this->warn("Baris {$nomorBaris}: data tidak valid.");
                        $gagal++;

                        continue;
                    }

                    // Tentukan faktor konversi satuan.
                    $faktor = match ($satuan) {
                        'kg', 'liter' => 1000,
                        'g', 'ml', 'pcs' => 1,
                        default => null,
                    };

                    if ($faktor === null) {
                        $this->warn("Baris {$nomorBaris}: satuan tidak dikenal.");
                        $gagal++;

                        continue;
                    }

                    // Tentukan satuan dasar database.
                    $satuanDasar = match ($satuan) {
                        'kg', 'g' => 'g',
                        'liter', 'ml' => 'ml',
                        'pcs' => 'pcs',
                    };

                    // Konversi stok dan harga ke satuan dasar.
                    $stokDasar = (float) $stok * $faktor;
                    $hargaDasar = (float) $harga / $faktor;

                    // Pastikan hasil konversi valid dan sesuai DECIMAL(10,2).
                    if (
                        ! is_finite($stokDasar) ||
                        ! is_finite($hargaDasar) ||
                        $stokDasar > 99999999.99 ||
                        $hargaDasar > 99999999.99
                    ) {
                        $this->warn("Baris {$nomorBaris}: nilai melebihi kapasitas database.");
                        $gagal++;

                        continue;
                    }

                    // Periksa kode dan nama bahan secara terpisah.
                    $bahanDenganKode = DB::table('bahans')
                        ->where('kode_bahan', $kode)
                        ->first();

                    $bahanDenganNama = DB::table('bahans')
                        ->where('nama_bahan', $nama)
                        ->first();

                    if ($bahanDenganKode || $bahanDenganNama) {
                        // Kode dan nama mengarah ke bahan yang sama.
                        if (
                            $bahanDenganKode &&
                            $bahanDenganNama &&
                            $bahanDenganKode->id == $bahanDenganNama->id
                        ) {
                            $this->warn("Baris {$nomorBaris}: bahan sudah ada, dilewati.");
                            $dilewati++;
                        } else {
                            $this->error("Baris {$nomorBaris}: konflik kode atau nama bahan.");
                            $gagal++;
                        }

                        continue;
                    }

                    // Simpan bahan baru.
                    DB::table('bahans')->insert([
                        'kode_bahan' => $kode,
                        'nama_bahan' => $nama,
                        'satuan_dasar' => $satuanDasar,
                        'stok' => $stokDasar,
                        'batas_minimum' => 0,
                        'harga_bahan' => $hargaDasar,
                        'tggl_update_harga' => now()->toDateString(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    $berhasil++;
                }
            });

            $this->newLine();
            $this->info('Import bahan selesai.');
            $this->line("Berhasil : {$berhasil}");
            $this->line("Dilewati : {$dilewati}");
            $this->line("Gagal    : {$gagal}");

            return $gagal > 0 ? self::FAILURE : self::SUCCESS;
        } catch (Throwable $e) {
            $this->error('Import gagal: ' . $e->getMessage());

            return self::FAILURE;
        } finally {
            fclose($file);
        }
    }
}
