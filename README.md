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
- Username/nomor telepon:
- Password:

**Manajer**
- Username:
- Password:

**Pelanggan (APK)**
- Nomor telepon:
- Password:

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

Lembar self-check berisi 14 butir penerimaan sesuai kebutuhan UKK.

Klaim dan langkah pengujian akan dilengkapi berdasarkan hasil pengujian yang benar-benar dilakukan.