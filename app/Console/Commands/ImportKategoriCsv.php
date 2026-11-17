<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class ImportKategoriCsv extends Command
{
    protected $signature = 'app:import-kategori-csv';

    protected $description = 'Import master kategori menu dari CSV';

    public function handle(): int
    {
        $path = storage_path('app/imports/master_kategori_menu.csv');

        if (! file_exists($path)) {
            $this->error('File master_kategori_menu.csv tidak ditemukan.');

            return self::FAILURE;
        }

        $file = fopen($path, 'r');

        if ($file === false) {
            $this->error('File CSV gagal dibuka.');

            return self::FAILURE;
        }

        try {
            $header = fgetcsv($file);

            $expectedHeader = [
                'kode_kategori',
                'nama_kategori',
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

                    // Lewati baris kosong.
                    if ($row === [null] || $row === []) {
                        $dilewati++;

                        continue;
                    }

                    // Validasi jumlah kolom.
                    if (count($row) !== 2) {
                        $this->warn("Baris {$nomorBaris}: jumlah kolom tidak sesuai.");
                        $gagal++;

                        continue;
                    }

                    [$kode, $nama] = array_map('trim', $row);

                    // Validasi data wajib.
                    if ($kode === '' || $nama === '') {
                        $this->warn("Baris {$nomorBaris}: data tidak lengkap.");
                        $gagal++;

                        continue;
                    }

                    // Validasi panjang kolom.
                    if (strlen($kode) > 255 || strlen($nama) > 255) {
                        $this->warn("Baris {$nomorBaris}: data melebihi panjang kolom.");
                        $gagal++;

                        continue;
                    }

                    // Periksa kategori berdasarkan kode.
                    $kategoriDenganKode = DB::table('kategoris')
                        ->where('kode_kategori', $kode)
                        ->first();

                    // Periksa kategori berdasarkan nama.
                    $kategoriDenganNama = DB::table('kategoris')
                        ->where('nama_kategori', $nama)
                        ->first();

                    if ($kategoriDenganKode || $kategoriDenganNama) {
                        // Kode dan nama mengarah ke kategori yang sama.
                        if (
                            $kategoriDenganKode &&
                            $kategoriDenganNama &&
                            $kategoriDenganKode->id == $kategoriDenganNama->id
                        ) {
                            $this->warn("Baris {$nomorBaris}: kategori {$kode} sudah ada, dilewati.");
                            $dilewati++;
                        } else {
                            $this->error("Baris {$nomorBaris}: konflik kode atau nama kategori.");
                            $gagal++;
                        }

                        continue;
                    }

                    // Simpan kategori baru.
                    DB::table('kategoris')->insert([
                        'kode_kategori' => $kode,
                        'nama_kategori' => $nama,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    $berhasil++;
                }
            });

            $this->newLine();
            $this->info('Import kategori selesai.');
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
