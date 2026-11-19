<?php

namespace App\Services;

use App\Models\Bahan;
use App\Models\DetailPesanan;
use App\Models\Menu;
use DateTimeImmutable;
use Illuminate\Support\Collection;

/**
 * Laporan Manajer (UKK Varian C, butir 9):
 *   1. Penjualan per menu per periode
 *   2. Bahan menipis
 *   3. Margin per menu
 *
 * Service ini hanya MEMBACA data. Tidak ada tabel atau kolom baru.
 */
class LaporanService
{
    public const PERIODE = [
        'hari_ini' => 'Hari ini',
        '7_hari' => '7 hari terakhir',
        'bulan_ini' => 'Bulan ini',
        'bulan_lalu' => 'Bulan sebelumnya',
        'kustom' => 'Rentang tanggal khusus',
    ];

    // Hanya pesanan selesai yang dihitung sebagai penjualan. Pesanan batal/baru/diproses tidak.
    public const STATUS_PENJUALAN = 'selesai';

    /**
     * Rentang waktu laporan dalam zona waktu aplikasi (default timezone PHP = APP_TIMEZONE).
     * Mengembalikan [awal 00:00:00, akhir 23:59:59], atau null bila rentang kustom tidak valid.
     *
     * @return array{0: DateTimeImmutable, 1: DateTimeImmutable}|null
     */
    public static function rentang(string $periode, ?string $mulai = null, ?string $akhir = null, ?DateTimeImmutable $sekarang = null): ?array
    {
        $hariIni = ($sekarang ?? new DateTimeImmutable())->setTime(0, 0, 0);

        switch ($periode) {
            case 'hari_ini':
                $awal = $hariIni;
                $selesai = $hariIni;
                break;

            case '7_hari':
                $awal = $hariIni->modify('-6 days');
                $selesai = $hariIni;
                break;

            case 'bulan_ini':
                $awal = $hariIni->modify('first day of this month');
                $selesai = $hariIni->modify('last day of this month');
                break;

            case 'bulan_lalu':
                $awal = $hariIni->modify('first day of last month');
                $selesai = $hariIni->modify('last day of last month');
                break;

            case 'kustom':
                $awal = self::tanggalValid($mulai);
                $selesai = self::tanggalValid($akhir);

                // Tanggal awal tidak boleh lebih besar dari tanggal akhir
                if ($awal === null || $selesai === null || $awal > $selesai) {
                    return null;
                }
                break;

            default:
                return null;
        }

        return [$awal->setTime(0, 0, 0), $selesai->setTime(23, 59, 59)];
    }

    // Format harus Y-m-d dan tanggalnya nyata (31 Februari ditolak)
    private static function tanggalValid(?string $nilai): ?DateTimeImmutable
    {
        if ($nilai === null || $nilai === '') {
            return null;
        }

        $tanggal = DateTimeImmutable::createFromFormat('!Y-m-d', $nilai);

        return ($tanggal !== false && $tanggal->format('Y-m-d') === $nilai) ? $tanggal : null;
    }

    /**
     * 1) Penjualan per menu.
     * jumlah terjual = SUM(detail_pesanans.jumlah_porsi)
     * total penjualan = SUM(detail_pesanans.jumlah_porsi * detail_pesanans.harga)
     * detail_pesanans.harga adalah harga satuan yang dibekukan saat pesanan dibuat,
     * jadi mengubah harga_jual di tabel menus TIDAK mengubah laporan ini.
     * Agregasi dilakukan di database; string SQL tetap, tanpa input pengguna.
     *
     * @return Collection<int, object{menu_id:int, nama_menu:string, ukuran:string, terjual:int|string, total_penjualan:int|string}>
     */
    public function penjualanPerMenu(DateTimeImmutable $awal, DateTimeImmutable $akhir): Collection
    {
        return DetailPesanan::query()
            ->join('pesanans', 'pesanans.id', '=', 'detail_pesanans.pesanan_id')
            ->join('menus', 'menus.id', '=', 'detail_pesanans.menu_id')
            ->where('pesanans.status', self::STATUS_PENJUALAN)
            ->whereBetween('pesanans.created_at', [$awal, $akhir])
            ->groupBy('detail_pesanans.menu_id', 'menus.nama_menu', 'menus.ukuran')
            ->selectRaw('detail_pesanans.menu_id, menus.nama_menu, menus.ukuran, '
                . 'SUM(detail_pesanans.jumlah_porsi) AS terjual, '
                . 'SUM(detail_pesanans.jumlah_porsi * detail_pesanans.harga) AS total_penjualan')
            ->orderByDesc('terjual')
            ->orderBy('menus.nama_menu')
            ->get();
    }

    /**
     * 2) Bahan menipis: stok saat ini <= batas minimum (satuan dasar bahan: g, ml, pcs).
     * Aturan yang sama dengan kartu "Bahan Menipis" di halaman Kelola Bahan.
     */
    public function bahanMenipis(): Collection
    {
        return Bahan::query()
            ->whereColumn('stok', '<=', 'batas_minimum')
            ->orderBy('stok')
            ->orderBy('nama_bahan')
            ->get(['id', 'kode_bahan', 'nama_bahan', 'satuan_dasar', 'stok', 'batas_minimum']);
    }

    /**
     * 3) Margin per menu = harga jual - HPP.
     * HPP = SUM(takaran resep x harga_bahan). Keduanya sudah dalam satuan dasar bahan.
     * Harga bahan diambil dari bahans.harga_bahan, yaitu harga terakhir yang tersimpan
     * (pembaruan dari Supplier menimpa kolom ini; bila Supplier gagal, harga terakhir tetap dipakai).
     *
     * @return Collection<int, array{menu:Menu, harga_jual:int, hpp:?int, margin:?int, persen:?float, catatan:?string}>
     */
    public function marginPerMenu(): Collection
    {
        return Menu::query()
            ->with('reseps.bahan:id,nama_bahan,harga_bahan')
            ->orderBy('nama_menu')
            ->orderBy('ukuran')
            ->get()
            ->map(function (Menu $menu) {
                $hasil = self::hitungHpp($menu->reseps->map(fn ($r) => [
                    'nama' => $r->bahan?->nama_bahan ?? 'bahan terhapus',
                    'takaran' => $r->takaran,
                    'harga' => $r->bahan?->harga_bahan,
                ])->all());

                $hargaJual = (int) round((float) $menu->harga_jual);
                $margin = $hasil['hpp'] === null ? null : $hargaJual - $hasil['hpp'];

                return [
                    'menu' => $menu,
                    'harga_jual' => $hargaJual,
                    'hpp' => $hasil['hpp'],
                    'margin' => $margin,
                    'persen' => ($margin === null || $hargaJual <= 0) ? null : round($margin / $hargaJual * 100, 1),
                    'catatan' => $hasil['catatan'],
                ];
            });
    }

    /**
     * HPP satu menu dalam rupiah bulat (dibulatkan setengah ke atas dari total, bukan per bahan).
     * Dihitung dengan bilangan bulat supaya tidak ada selisih desimal:
     * takaran (2 desimal) x harga (2 desimal) -> satuan 1/10.000 rupiah.
     *
     * Bila menu belum punya resep atau ada bahan yang harganya belum terisi, HPP = null
     * (BUKAN 0), sebab angka 0 akan menampilkan margin palsu.
     *
     * @param  array<int, array{nama?:string, takaran:int|float|string, harga:int|float|string|null}>  $baris
     * @return array{hpp:?int, catatan:?string}
     */
    public static function hitungHpp(array $baris): array
    {
        if ($baris === []) {
            return ['hpp' => null, 'catatan' => 'Belum ada resep'];
        }

        $tanpaHarga = [];
        $total = 0;

        foreach ($baris as $b) {
            if ($b['harga'] === null || $b['harga'] === '') {
                $tanpaHarga[] = $b['nama'] ?? 'bahan';

                continue;
            }

            $total += (int) round((float) $b['takaran'] * 100) * (int) round((float) $b['harga'] * 100);
        }

        if ($tanpaHarga !== []) {
            return ['hpp' => null, 'catatan' => 'Harga belum diisi: ' . implode(', ', $tanpaHarga)];
        }

        return ['hpp' => intdiv($total + 5000, 10000), 'catatan' => null];
    }
}