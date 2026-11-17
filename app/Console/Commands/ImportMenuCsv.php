<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class ImportMenuCsv extends Command
{
    protected $signature = 'app:import-menu-csv';

    protected $description = 'Import data menu dari CSV';

    public function handle(): int
    {
        $path = storage_path('app/imports/menu.csv');

        if (! file_exists($path)) {
            $this->error('File menu.csv tidak ditemukan.');

            return self::FAILURE;
        }

        $file = fopen($path, 'r');

        if ($file === false) {
            $this->error('File menu.csv gagal dibuka.');

            return self::FAILURE;
        }

        try {
            $header = fgetcsv($file);

            $expectedHeader = [
                'kode',
                'nama_menu',
                'kategori',
                'harga_jual',
            ];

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

                    if (count($row) !== 4) {
                        $this->warn("Baris {$nomorBaris}: jumlah kolom tidak sesuai.");
                        $gagal++;

                        continue;
                    }

                    [$kode, $nama, $namaKategori, $harga] = $row;

                    $kode = trim($kode);
                    $nama = trim($nama);
                    $namaKategori = trim($namaKategori);
                    $harga = trim($harga);

                    // Validasi data wajib dan harga.
                    if (
                        $kode === '' ||
                        $nama === '' ||
                        $namaKategori === '' ||
                        $harga === '' ||
                        ! is_numeric($harga) ||
                        ! is_finite((float) $harga) ||
                        (float) $harga <= 0
                    ) {
                        $this->warn("Baris {$nomorBaris}: data tidak valid.");
                        $gagal++;

                        continue;
                    }

                    // Pastikan harga sesuai kapasitas DECIMAL(10,2).
                    if ((float) $harga > 99999999.99) {
                        $this->warn("Baris {$nomorBaris}: harga melebihi kapasitas database.");
                        $gagal++;

                        continue;
                    }

                    // Cari kategori yang sudah terdaftar.
                    $kategoriId = DB::table('kategoris')
                        ->where('nama_kategori', $namaKategori)
                        ->value('id');

                    if (! $kategoriId) {
                        $this->warn(
                            "Baris {$nomorBaris}: kategori {$namaKategori} belum terdaftar."
                        );

                        $gagal++;

                        continue;
                    }

                    // Periksa kode dan nama menu secara terpisah.
                    $menuDenganKode = DB::table('menus')
                        ->where('kode_menu', $kode)
                        ->first();

                    $menuDenganNama = DB::table('menus')
                        ->where('nama_menu', $nama)
                        ->first();

                    if ($menuDenganKode || $menuDenganNama) {
                        // Kode dan nama mengarah ke menu yang sama.
                        if (
                            $menuDenganKode &&
                            $menuDenganNama &&
                            $menuDenganKode->id == $menuDenganNama->id
                        ) {
                            $this->warn("Baris {$nomorBaris}: menu {$kode} sudah ada, dilewati.");
                            $dilewati++;
                        } else {
                            $this->error("Baris {$nomorBaris}: konflik kode atau nama menu.");
                            $gagal++;
                        }

                        continue;
                    }

                    // Simpan menu baru.
                    DB::table('menus')->insert([
                        'kategori_id' => $kategoriId,
                        'kode_menu' => $kode,
                        'nama_menu' => $nama,
                        'ukuran' => 'reguler',
                        'harga_jual' => $harga,
                        'is_aktif' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    $berhasil++;
                }
            });

            $this->newLine();
            $this->info('Import menu selesai.');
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
