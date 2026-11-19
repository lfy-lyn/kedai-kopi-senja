<?php

namespace App\Services;

use App\Models\Bahan;
use App\Models\DetailPesanan;
use App\Models\Menu;
use App\Models\PemakaianBahan;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Aturan bisnis pesanan dipusatkan di sini karena dipakai beberapa komponen
 * (Buat Pesanan, Pesanan) dan nanti REST API Pelanggan, dan prosesnya
 * melibatkan banyak tabel sekaligus (pesanan, detail, bahan, pemakaian).
 *
 * Pelanggaran aturan dilempar sebagai ValidationException (pola yang sama dengan
 * halaman stok), sehingga Livewire langsung menampilkannya di $errors.
 */
class PesananService
{
    public const SERVICE_PERSEN = 5;
    public const PAJAK_PERSEN = 10;

    /** Alur status: tidak boleh loncat. Kunci = status sekarang, nilai = satu-satunya tujuan sah. */
    private const ALUR_STATUS = [
        'baru' => 'diproses',
        'diproses' => 'selesai',
    ];

    /**
     * Buat pesanan multi-item.
     *
     * @param  array<int,int>  $item  [menu_id => jumlah porsi]
     */
    public function buat(User $pembuat, array $item, int $nomorMeja, string $metode): Pesanan
    {
        abort_unless(in_array($pembuat->role, ['kasir', 'pelanggan'], true), 403, 'Peran Anda tidak boleh membuat pesanan.');

        $item = $this->rapikanItem($item);

        if ($item === []) {
            self::tolak('keranjang', 'Pilih minimal satu menu.');
        }

        if ($nomorMeja < 1 || $nomorMeja > 10) {
            self::tolak('keranjang', 'Nomor meja harus antara 1 sampai 10.');
        }

        if (! in_array($metode, ['tunai', 'qris'], true)) {
            self::tolak('keranjang', 'Metode pembayaran harus Tunai atau QRIS.');
        }

        return DB::transaction(function () use ($pembuat, $item, $nomorMeja, $metode) {
            // Pelanggan hanya boleh punya satu pesanan berstatus Baru.
            if ($pembuat->role === 'pelanggan') {
                $sudahAda = Pesanan::where('user_id', $pembuat->id)->where('status', 'baru')->lockForUpdate()->exists();

                if ($sudahAda) {
                    self::tolak('keranjang', 'Anda masih memiliki pesanan berstatus Baru.');
                }
            }

            // 1) Muat menu + resep, pastikan semuanya boleh dipesan.
            $menus = Menu::with('reseps')->whereIn('id', array_keys($item))->get()->keyBy('id');

            foreach ($item as $menuId => $jumlah) {
                $menu = $menus->get($menuId);

                if (! $menu) {
                    self::tolak('keranjang', 'Ada menu yang tidak ditemukan.');
                }

                if (! $menu->is_aktif) {
                    self::tolak('keranjang', "Menu {$menu->nama_menu} sedang nonaktif dan tidak dapat dipesan.");
                }

                if ($menu->reseps->isEmpty()) {
                    self::tolak('keranjang', "Menu {$menu->nama_menu} belum memiliki resep dan tidak dapat dipesan.");
                }
            }

            // 2) Kebutuhan bahan DIGABUNG lintas item, lalu kunci baris bahan.
            $kebutuhan = self::hitungKebutuhan($menus, $item);

            $bahans = Bahan::whereIn('id', array_keys($kebutuhan))
                ->orderBy('id') // urutan konsisten mencegah deadlock antar transaksi
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            // 3) Cek semua bahan dulu; tolak dan tampilkan SEMUA bahan yang kurang.
            $kekurangan = self::cariKekurangan($kebutuhan, $bahans);

            if ($kekurangan !== []) {
                self::tolak('keranjang', array_map(
                    fn ($k) => "Stok {$k['bahan']} tidak cukup: butuh " . self::angka($k['butuh']) . " {$k['satuan']}, "
                        . 'tersedia ' . self::angka($k['tersedia']) . " {$k['satuan']} (kurang " . self::angka($k['kurang']) . ').',
                    $kekurangan,
                ));
            }

            // 4) Hitung biaya dari harga menu SAAT INI (kemudian dibekukan di tabel).
            $subtotal = 0;
            $baris = [];

            foreach ($item as $menuId => $jumlah) {
                $harga = (int) round((float) $menus[$menuId]->harga_jual);
                $subtotal += $harga * $jumlah;
                $baris[] = ['menu_id' => $menuId, 'jumlah_porsi' => $jumlah, 'harga' => $harga];
            }

            $tagihan = self::hitungTagihan($subtotal);

            // 5) Simpan pesanan. Semua angka adalah snapshot, tidak dihitung ulang dari tabel menu.
            $pesanan = Pesanan::create([
                'user_id' => $pembuat->id,
                'nomor_meja' => $nomorMeja,
                'status' => 'baru',
                'metode_pembayaran' => $metode,
                'subtotal' => $tagihan['subtotal'],
                'diskon' => $tagihan['diskon'],
                'servis_charge' => $tagihan['service'],
                'pajak' => $tagihan['pajak'],
                'total_harga' => $tagihan['total'],
            ]);

            foreach ($baris as $b) {
                DetailPesanan::create($b + ['pesanan_id' => $pesanan->id, 'diskon' => 0]);
            }

            // 6) Potong stok + catat pemakaian per bahan (dipakai untuk mengembalikan stok saat batal).
            foreach ($kebutuhan as $bahanId => $centi) {
                $bahan = $bahans[$bahanId];

                $bahan->stok = (self::keCenti($bahan->stok) - $centi) / 100;
                $bahan->save();

                PemakaianBahan::create([
                    'pesanan_id' => $pesanan->id,
                    'bahan_id' => $bahanId,
                    'jumlah_pemakaian' => $centi / 100,
                    'satuan_dasar' => $bahan->satuan_dasar,
                ]);
            }

            return $pesanan;
        });
    }

    /** Ubah status satu langkah ke depan. Loncat atau mundur ditolak di server. */
    public function ubahStatus(User $user, int $pesananId, string $statusTujuan): Pesanan
    {
        $this->pastikanKasir($user, 'mengubah status pesanan');

        return DB::transaction(function () use ($pesananId, $statusTujuan) {
            // Kunci baris pesanan: dua klik bersamaan tidak bisa melompati status.
            $pesanan = Pesanan::lockForUpdate()->findOrFail($pesananId);
            $sah = self::ALUR_STATUS[$pesanan->status] ?? null;

            if ($sah !== $statusTujuan) {
                self::tolak('pesanan', $sah
                    ? "Status {$pesanan->status} hanya dapat diubah ke {$sah}, tidak boleh loncat."
                    : "Pesanan berstatus {$pesanan->status} tidak dapat diubah lagi.");
            }

            $pesanan->update(['status' => $statusTujuan]);

            return $pesanan;
        });
    }

    /** Batalkan pesanan: hanya status Baru, hanya Kasir, stok kembali. */
    public function batalkan(User $user, int $pesananId): Pesanan
    {
        $this->pastikanKasir($user, 'membatalkan pesanan');

        return DB::transaction(function () use ($pesananId) {
            $pesanan = Pesanan::lockForUpdate()->findOrFail($pesananId);

            // Dicek ULANG setelah baris dikunci, sehingga stok tidak bisa dikembalikan dua kali.
            if ($pesanan->status !== 'baru') {
                self::tolak('pesanan', 'Pesanan hanya dapat dibatalkan saat berstatus Baru.');
            }

            // Kembalikan sesuai yang BENAR-BENAR dipotong saat pesanan dibuat,
            // bukan dihitung ulang dari resep (resep bisa saja sudah diubah Manajer).
            $pemakaians = PemakaianBahan::where('pesanan_id', $pesanan->id)->get();

            $bahans = Bahan::whereIn('id', $pemakaians->pluck('bahan_id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($pemakaians as $pemakaian) {
                $bahan = $bahans[$pemakaian->bahan_id];

                $bahan->stok = (self::keCenti($bahan->stok) + self::keCenti($pemakaian->jumlah_pemakaian)) / 100;
                $bahan->save();
            }

            $pesanan->update(['status' => 'batal']);

            return $pesanan;
        });
    }

    /**
     * Biaya pesanan. Semua angka RUPIAH BULAT (integer), pembulatan half-up.
     * Urutan wajib: subtotal -> service 5% dari subtotal -> pajak 10% dari (subtotal + service).
     *
     * @return array{subtotal:int, diskon:int, service:int, pajak:int, total:int}
     */
    public static function hitungTagihan(int $subtotal, int $diskon = 0): array
    {
        $dasar = max(0, $subtotal - $diskon);

        $service = intdiv($dasar * self::SERVICE_PERSEN + 50, 100);
        $pajak = intdiv(($dasar + $service) * self::PAJAK_PERSEN + 50, 100);

        return [
            'subtotal' => $subtotal,
            'diskon' => $diskon,
            'service' => $service,
            'pajak' => $pajak,
            'total' => $dasar + $service + $pajak,
        ];
    }

    /**
     * Jumlahkan kebutuhan bahan lintas semua item (satuan: seperseratus, integer).
     * Contoh: 2 Latte + 1 Cappuccino, keduanya memakai Susu -> kebutuhan Susu = jumlah takaran keduanya.
     *
     * @param  iterable<int,object>  $menus  koleksi menu ber-key id, masing-masing punya ->reseps
     * @param  array<int,int>        $item   [menu_id => jumlah]
     * @return array<int,int>        [bahan_id => kebutuhan dalam seperseratus satuan dasar]
     */
    public static function hitungKebutuhan(iterable $menus, array $item): array
    {
        $kebutuhan = [];

        foreach ($item as $menuId => $jumlah) {
            foreach ($menus[$menuId]->reseps as $resep) {
                $kebutuhan[$resep->bahan_id] = ($kebutuhan[$resep->bahan_id] ?? 0)
                    + self::keCenti($resep->takaran) * $jumlah;
            }
        }

        ksort($kebutuhan);

        return $kebutuhan;
    }

    /**
     * @param  array<int,int>  $kebutuhan
     * @param  iterable<int,object>  $bahans  ber-key id
     * @return array<int, array{bahan:string, butuh:float, tersedia:float, kurang:float, satuan:string}>
     */
    public static function cariKekurangan(array $kebutuhan, iterable $bahans): array
    {
        $kurang = [];

        foreach ($kebutuhan as $bahanId => $butuh) {
            $bahan = $bahans[$bahanId];
            $tersedia = self::keCenti($bahan->stok);

            if ($tersedia < $butuh) {
                $kurang[] = [
                    'bahan' => $bahan->nama_bahan,
                    'butuh' => $butuh / 100,
                    'tersedia' => $tersedia / 100,
                    'kurang' => ($butuh - $tersedia) / 100,
                    'satuan' => $bahan->satuan_dasar,
                ];
            }
        }

        return $kurang;
    }

    /**
     * Berapa porsi menu yang masih bisa dibuat dari stok sekarang.
     * Menu wajib dimuat bersama relasi reseps.bahan agar tidak query berulang.
     */
    public static function porsiTersedia(Menu $menu): int
    {
        if ($menu->reseps->isEmpty()) {
            return 0;
        }

        $porsi = PHP_INT_MAX;

        foreach ($menu->reseps as $resep) {
            $takaran = self::keCenti($resep->takaran);

            if ($takaran > 0) {
                $porsi = min($porsi, intdiv(self::keCenti($resep->bahan->stok), $takaran));
            }
        }

        return $porsi === PHP_INT_MAX ? 0 : $porsi;
    }

    /** nonaktif | tanpa_resep | habis | tersedia */
    public static function statusMenu(Menu $menu): string
    {
        return match (true) {
            ! $menu->is_aktif => 'nonaktif',
            $menu->reseps->isEmpty() => 'tanpa_resep',
            self::porsiTersedia($menu) < 1 => 'habis',
            default => 'tersedia',
        };
    }

    /** Desimal -> integer seperseratus (hindari galat float seperti 0.1 + 0.2). */
    public static function keCenti(float|int|string $nilai): int
    {
        return (int) round((float) $nilai * 100);
    }

    /** 400.00 -> "400", 0.30 -> "0,3" */
    private static function angka(float $nilai): string
    {
        return rtrim(rtrim(number_format($nilai, 2, ',', '.'), '0'), ',');
    }

    /** @param  string|array<int,string>  $pesan */
    private static function tolak(string $kunci, string|array $pesan): never
    {
        throw ValidationException::withMessages([$kunci => $pesan]);
    }

    /**
     * Buang input tidak valid dan paksa bentuk [menu_id => jumlah > 0].
     * Data keranjang datang dari browser, jadi tidak dipercaya begitu saja.
     *
     * @param  array<mixed>  $item
     * @return array<int,int>
     */
    private function rapikanItem(array $item): array
    {
        $bersih = [];

        foreach ($item as $menuId => $jumlah) {
            $jumlah = (int) $jumlah;

            if ((int) $menuId > 0 && $jumlah > 0) {
                $bersih[(int) $menuId] = $jumlah;
            }
        }

        return $bersih;
    }

    private function pastikanKasir(User $user, string $aksi): void
    {
        abort_unless($user->role === 'kasir', 403, "Hanya Kasir yang boleh {$aksi}.");
    }
}