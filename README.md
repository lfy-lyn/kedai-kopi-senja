# KEDAI KOPI SENJA
Dokumentasi Aplikasi UKK RPL 2026/2027

## 1. Deskripsi

Kedai Kopi Senja adalah aplikasi pengelolaan operasional kafe.

Aplikasi terdiri dari:
- Web untuk Kasir dan Manajer.
- Aplikasi Android untuk Pelanggan.

**Teknologi:**
- Backend: Laravel 13, PHP, MySQL.
- Web: Livewire 4 dan Tailwind CSS 4.
- Mobile: Ionic React dan Capacitor 8.

## 2. Menjalankan Aplikasi

### Backend Laravel

1. Masuk ke folder project.
2. Install dependency:

```bash
composer install
```

3. Salin `.env.example` menjadi `.env`.
4. Sesuaikan konfigurasi database pada `.env`.
5. Generate application key:

```bash
php artisan key:generate
```

6. Siapkan database menggunakan langkah pada bagian **Data Awal dan Database**.
7. Jalankan server:

```bash
php artisan serve --host=0.0.0.0 --port=8000
```

### Mobile

- Folder project: `mobile/`
- APK final disimpan di folder `/apk`.
- Alamat API diatur melalui `VITE_API_BASE_URL` pada `mobile/.env`.

Untuk membuat ulang aplikasi:

```bash
cd mobile
npm ci
npm run build
npx cap sync android
cd android
./gradlew assembleDebug
```

Hasil APK debug:

```text
mobile/android/app/build/outputs/apk/debug/app-debug.apk
```

**Catatan:** Alamat API pada APK harus menggunakan IP server yang dapat dijangkau HP, bukan `localhost`.

## 3. Akun Pengujian

Akun pengujian diisi menggunakan akun yang tersedia pada database final.

**Kasir**
- Username: kasir
- Password: 123admin

**Manajer**
- Username: manager
- Password: 123admin

**Pelanggan (APK)**
- Nomor telepon: 081234567892
- Password: password

## 4. Data Awal dan Database

Database menggunakan MySQL.

Migrasi berada di:

```text
database/migrations/
```

File CSV untuk data awal disimpan di:

```text
storage/app/imports/
```

### Urutan Setup Database

Jalankan perintah dari folder utama project Laravel.

**1. Migrasi database dan seeder bawaan**

```bash
php artisan migrate:fresh --seed
```

Perhatian: `migrate:fresh` menghapus seluruh tabel beserta datanya sebelum membuat ulang database. Gunakan hanya saat menyiapkan database baru atau ketika memang ingin mengulang dari awal.

**2. Import data CSV**

Jalankan secara berurutan:

```bash
php artisan app:import-kategori-csv
php artisan app:import-bahan-csv
php artisan app:import-menu-csv
php artisan app:import-resep-csv
```

Urutan import dimulai dari kategori dan bahan, kemudian menu, lalu resep karena data resep bergantung pada data menu dan bahan.

**3. Masukkan data demo**

```bash
php artisan db:seed --class=DemoSeeder
```

Jalankan `DemoSeeder` setelah proses import CSV selesai.

## 5. Keputusan Implementasi

- Aplikasi dibagi menjadi web untuk Kasir dan Manajer serta aplikasi Android untuk Pelanggan.
- Aplikasi Android berkomunikasi dengan backend Laravel melalui REST API.
- Alamat API pada aplikasi Android menggunakan konfigurasi `VITE_API_BASE_URL`.

## 6. Fitur yang Belum Selesai / Keterbatasan

Berdasarkan progres pengembangan saat ini, fitur opsional berikut belum selesai:

- O1: Pilihan ukuran Regular/Large.
- O2: Diskon happy hour.
- O4: Laporan jam sibuk.
- O5: Reset password melalui email.

Status fitur wajib akan dicantumkan berdasarkan hasil pengujian akhir. Fitur yang belum diuji tidak diklaim telah terpenuhi.

## 7. Referensi dan Bantuan

Pengembangan dibantu AI untuk diskusi, penjelasan, debugging, dan bantuan penulisan kode.

Kode dan hasil bantuan tetap diperiksa serta diuji pada project.

Referensi teknis:
- Dokumentasi Laravel.
- Dokumentasi Livewire.
- Dokumentasi Ionic.
- Dokumentasi Capacitor.

## 8. Self-Check

### A. Butir Penerimaan Wajib

| No. | Butir Penerimaan | Klaim | Langkah Uji Singkat |
|---|---|---|---|
| 1 | Kelola bahan, menu, dan resep | Ya | Tambahkan dan ubah bahan, pastikan satuan dasar digunakan dan nama bahan tidak ganda. Kelola menu termasuk menonaktifkannya, lalu buat resep dengan beberapa bahan dan takaran. |
| 2 | Pencatatan stok masuk dan batas minimum | Ya | Catat stok masuk, ubah batas minimum bahan melalui akun Manajer, lalu periksa daftar bahan menipis. |
| 3 | Pesanan beberapa item dan pengurangan stok | Ya | Buat pesanan dengan beberapa menu dan jumlah porsi, periksa pengurangan stok berdasarkan resep. Uji juga menu tanpa resep dan menu nonaktif. |
| 4 | Penolakan pesanan ketika stok tidak cukup | Ya | Buat pesanan yang membutuhkan bahan melebihi stok tersedia. Pastikan pesanan ditolak dan kebutuhan bahan gabungan dihitung dengan benar. |
| 5 | Status menu Habis otomatis | Ya | Kurangi stok bahan hingga tidak cukup untuk membuat satu porsi, lalu periksa status menu. |
| 6 | Status dan pembatalan pesanan | Ya | Uji perubahan status Baru → Diproses → Selesai, penolakan perubahan status yang melompati urutan, serta pembatalan oleh Kasir saat status Baru dan pengembalian stok. |
| 7 | Struk dan perhitungan biaya | Ya | Buat pesanan dan periksa subtotal, service 5%, pajak 10% setelah service, serta total. Ubah harga menu dan periksa kembali struk transaksi lama. |
| 8 | HPP dan margin menu | Ya | Periksa perhitungan HPP berdasarkan takaran resep dan harga bahan, kemudian cocokkan margin dengan harga jual dikurangi HPP. |
| 9 | Laporan dan hak akses | Ya | Periksa laporan penjualan, bahan menipis, dan margin melalui akun Manajer. Uji pembatasan akses Manajer dan Kasir, termasuk akses melalui alamat halaman langsung. |
| 10 | Import data awal CSV | Ya | Import data bahan, menu, dan resep. Periksa normalisasi satuan, pencocokan nama bahan yang salah ketik, pengabaian bahan tidak dikenal, serta batas minimum awal 0. |
| 11 | Integrasi Supplier | Ya | Uji pengambilan harga bahan menggunakan API key. Uji kondisi layanan tidak tersedia dan pastikan sistem menggunakan harga terakhir beserta tanggal pembaruannya. |
| 12 | Akun pelanggan melalui APK | Ya | Daftarkan pelanggan dengan nomor HP unik, uji validasi password minimal 8 karakter, login, ganti password, reset password oleh Kasir, pergantian password saat login berikutnya, dan logout. |
| 13 | Pemesanan pelanggan melalui APK | Ya | Login sebagai pelanggan, pilih nomor meja, buat pesanan, dan periksa aturan stok serta pembatasan satu pesanan berstatus Baru. |
| 14 | Pemantauan status dan struk pelanggan | Ya | Periksa status dan struk pesanan melalui akun pelanggan. Pastikan pelanggan tidak dapat membuka pesanan milik pelanggan lain. |

### B. Fitur Opsional

| Kode | Fitur Opsional | Dikerjakan |
|---|---|---|
| O1 | Ukuran Reguler dan Large untuk kategori Minuman | Tidak |
| O2 | Promo happy hour | Tidak |
| O3 | Penyesuaian stok karena bahan rusak atau opname dengan alasan wajib | Ya |
| O4 | Laporan jam ramai berdasarkan jumlah pesanan per jam | Tidak |
| O5 | Reset password pelanggan melalui email tiruan lokal | Tidak |