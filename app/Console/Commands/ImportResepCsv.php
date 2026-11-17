<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class ImportResepCsv extends Command
{
    protected $signature = 'app:import-resep-csv';

    protected $description = 'Import resep menu dari CSV';

    public function handle(): int
    {
        $path = storage_path('app/imports/resep.csv');

        if (! file_exists($path)) {
            $this->error('File resep.csv tidak ditemukan.');

            return self::FAILURE;
        }

        $file = fopen($path, 'r');

        if ($file === false) {
            $this->error('File resep.csv gagal dibuka.');

            return self::FAILURE;
        }

        try {
            $header = fgetcsv($file);

            $expectedHeader = [
                'kode_menu',
                'nama_bahan',
                'takaran',
                'satuan',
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

                    // Validasi jumlah kolom.
                    if (count($row) !== 4) {
                        $this->warn("Baris {$nomorBaris}: jumlah kolom tidak sesuai.");
                        $gagal++;

                        continue;
                    }

                    [$kodeMenu, $namaBahan, $takaran, $satuan] = $row;

                    $kodeMenu = trim($kodeMenu);
                    $namaBahan = strtolower(trim($namaBahan));
                    $takaran = trim($takaran);
                    $satuan = strtolower(trim($satuan));

                    // Validasi data wajib dan takaran.
                    if (
                        $kodeMenu === '' ||
                        $namaBahan === '' ||
                        $takaran === '' ||
                        $satuan === '' ||
                        ! is_numeric($takaran) ||
                        ! is_finite((float) $takaran) ||
                        (float) $takaran <= 0
                    ) {
                        $this->warn("Baris {$nomorBaris}: data tidak valid.");
                        $gagal++;

                        continue;
                    }

                    // Cari menu berdasarkan kode.
                    $menuId = DB::table('menus')
                        ->where('kode_menu', $kodeMenu)
                        ->value('id');

                    if (! $menuId) {
                        $this->warn("Baris {$nomorBaris}: menu {$kodeMenu} tidak ditemukan.");
                        $gagal++;

                        continue;
                    }

                    // Normalisasi typo dari CSV.
                    $namaBahan = match ($namaBahan) {
                        'biji kopi arabica' => 'biji kopi arabika',
                        default => $namaBahan,
                    };

                    // Cari bahan berdasarkan nama tanpa membedakan kapital.
                    $bahan = DB::table('bahans')
                        ->whereRaw('LOWER(nama_bahan) = ?', [$namaBahan])
                        ->first();

                    if (! $bahan) {
                        $this->warn(
                            "Baris {$nomorBaris}: bahan {$namaBahan} tidak terdaftar, dilewati."
                        );

                        $dilewati++;

                        continue;
                    }

                    // Tentukan faktor konversi.
                    $faktor = match ($satuan) {
                        'kg', 'liter' => 1000,
                        'g', 'ml', 'pcs' => 1,
                        default => null,
                    };

                    if ($faktor === null) {
                        $this->warn("Baris {$nomorBaris}: satuan {$satuan} tidak dikenal.");
                        $gagal++;

                        continue;
                    }

                    // Tentukan satuan dasar.
                    $satuanDasar = match ($satuan) {
                        'kg', 'g' => 'g',
                        'liter', 'ml' => 'ml',
                        'pcs' => 'pcs',
                    };

                    // Pastikan satuan resep cocok dengan satuan bahan.
                    if ($bahan->satuan_dasar !== $satuanDasar) {
                        $this->warn(
                            "Baris {$nomorBaris}: satuan resep tidak cocok dengan bahan {$bahan->nama_bahan}."
                        );

                        $gagal++;

                        continue;
                    }

                    // Konversi takaran ke satuan dasar.
                    $takaranDasar = (float) $takaran * $faktor;

                    if (
                        ! is_finite($takaranDasar) ||
                        $takaranDasar <= 0
                    ) {
                        $this->warn("Baris {$nomorBaris}: hasil konversi takaran tidak valid.");
                        $gagal++;

                        continue;
                    }

                    // Periksa apakah resep sudah terdaftar.
                    $resepSudahAda = DB::table('reseps')
                        ->where('menu_id', $menuId)
                        ->where('bahan_id', $bahan->id)
                        ->exists();

                    if ($resepSudahAda) {
                        $this->warn(
                            "Baris {$nomorBaris}: resep {$kodeMenu} - {$bahan->nama_bahan} sudah ada, dilewati."
                        );

                        $dilewati++;

                        continue;
                    }

                    // Simpan resep baru.
                    DB::table('reseps')->insert([
                        'menu_id' => $menuId,
                        'bahan_id' => $bahan->id,
                        'takaran' => $takaranDasar,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    $berhasil++;
                }
            });

            $this->newLine();
            $this->info('Import resep selesai.');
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
