# Chikumi Bangkalan: Sistem E-Commerce dan Monitoring UMKM

Aplikasi web untuk UMKM **Chikumi Bangkalan** yang menggabungkan toko online, kasir (point of sale), dan pemantauan usaha dalam satu sistem. Pelanggan dapat memesan Chikumi secara online dengan ongkos kirim terhitung otomatis dan membayar melalui payment gateway sandbox. Kasir mencatat transaksi di toko dan memproses pesanan online. Owner memantau penjualan, stok, pengeluaran, serta laba dari satu dashboard.

Proyek ini dikerjakan untuk mata kuliah **Proyek Perangkat Lunak (PPL)**, Semester Ganjil 2026/2027, dengan pendekatan Agile (Scrum sederhana).

## Fitur

**Owner**
- Dashboard usaha: omzet, pengeluaran, laba bersih, jumlah transaksi, dan kondisi stok
- Pengelolaan produk, ukuran (Regular/Large), varian (filling, dipping sauce, seasoning), harga, dan stok
- Pencatatan penambahan stok, pengeluaran usaha, rekap pendapatan per periode, serta laba kotor dan laba bersih
- **Penanda merah stok minimum** (rule-based): baris produk ditandai merah bila stok ≤ batas minimum
- **Prediksi kebutuhan stok** (Simple Moving Average 3 minggu) beserta saran restock

**Kasir**
- Daftar produk dan varian, pencatatan transaksi dengan total terhitung otomatis
- Pencatatan pembayaran tunai/non-tunai beserta kembalian dan struk
- Riwayat transaksi, serta pengelolaan status pesanan online (siap dikirim/diambil, selesai)

**Pelanggan**
- Registrasi dan login, katalog, pilihan ukuran dan varian dengan harga yang langsung menyesuaikan
- Keranjang, checkout, pilihan diantar kurir atau ambil di tempat
- Ongkos kirim dari API RajaOngkir (Komerce), pembayaran melalui Duitku (sandbox)
- Riwayat dan status pesanan

## Teknologi

- Laravel 13 (PHP 8.3)
- MySQL / MariaDB
- Vite dan Tailwind CSS 4
- API pembayaran: Duitku (sandbox)
- API ongkos kirim: RajaOngkir / Komerce

## Cara Menjalankan

### 1. Prasyarat

- PHP 8.3 atau lebih baru
- Composer
- Node.js dan npm
- MySQL atau MariaDB (misalnya lewat XAMPP atau Laragon)

### 2. Clone repositori

```bash
git clone https://github.com/ppl-chikumi-bangkalan/PPL-Chikumi-Bangkalan.git
cd PPL-Chikumi-Bangkalan
```

### 3. Siapkan database

Buat database kosong bernama `chikumi`. Skrip `database/db.php` memakai koneksi `127.0.0.1` dengan user `root` tanpa password. Kalau pengaturan MySQL kamu berbeda, ubah `database/db.php` dan bagian `DB_*` di `.env`.

```sql
CREATE DATABASE chikumi;
```

### 4. Instal dan isi data awal

Cara cepat (menjalankan seluruh langkah setup sekaligus):

```bash
composer setup
```

Atau langkah demi langkah:

```bash
composer install
cp .env.example .env       # di Windows: copy .env.example .env
php artisan key:generate
php database/migrate.php   # membuat ulang seluruh tabel (data lama terhapus)
php database/seed.php      # akun contoh, produk contoh, dan riwayat penjualan
npm install
npm run build
```

### 5. Isi kunci API di `.env` (opsional)

| Variabel | Keterangan |
|---|---|
| `DUITKU_MERCHANT_CODE`, `DUITKU_API_KEY` | Akun sandbox Duitku. Jika dikosongkan, pembayaran berjalan dalam mode simulasi. |
| `RAJAONGKIR_API_KEY` | Kunci API RajaOngkir (Komerce). Jika dikosongkan, ongkir memakai tarif flat. |

Kunci API hanya disimpan di `.env`, yang sudah masuk `.gitignore`. Jangan commit kunci API ke repositori.

### 6. Jalankan aplikasi

```bash
php artisan serve
```

Buka `http://localhost:8000`. Saat mengembangkan tampilan, jalankan juga `npm run dev` di terminal lain.

### Akun contoh (dari seeder)

| Peran | Email | Password |
|---|---|---|
| Owner | owner@chikumi.com | owner123 |
| Kasir | kasir@chikumi.com | kasir123 |
| Pelanggan | customer@gmail.com | customer123 |

## Pengujian

```bash
php artisan test
```

Pengujian otomatis ada di folder `tests/`. Laporan pengujian tiap fitur ada di `docs/LAPORAN-TESTING-*.md`, dan dokumentasi API ada di `docs/API-*.md`.

## Tim dan Peran

| Nama | NIM | Peran |
|---|---|---|
| Najwa Faizah | 24-195 | Product Owner + System Analyst |
| Muhammad Ammar Abdulhakim | 24-109 | Scrum Master + Dokumentasi & Branding |
| Laila Maghfiroh | 24-006 | UI/UX Designer + Frontend Developer |
| Mohammad Al Farabi Sidqi | 24-046 | Backend Developer |
| Farhan Alfian Anshori | 24-088 | QA |
| Dewi Hajar Sintiasari | 24-041 | Frontend Developer |

## Manajemen Proyek

- Board Jira: https://amarabdlhkm.atlassian.net/jira/software/projects/CHIK/boards/2
- Catatan sprint dan rekap rencana vs realisasi: https://docs.google.com/document/d/18kAg0feEdAOmCZD31ZUEVXFFAbSzh9Vn3rjWuSIe-UY/edit
- Komunikasi tim: Discord (kanal `#diskusi`, `#github-notif`, `#board-notif`)

### Alur kerja

1. Ambil kartu di Jira dan pindahkan ke **In Progress**.
2. Buat branch dengan kode kartu, misalnya `CHIK-36-transaksi-kasir`.
3. Tulis pesan commit diawali kode kartu, misalnya `[CHIK-36] simpan transaksi kasir`.
4. Buat pull request ke `main` dengan judul yang memuat kode kartu, lalu pindahkan kartu ke **In Review**.
5. Pull request di-review dan di-approve minimal satu anggota lain sebelum di-merge.
6. Setelah lolos uji QA, kartu dipindahkan ke **Done**.

Tulis kode kartu sebagai `CHIK-xx` di Git. Jangan tulis `PPL-xx` di branch, commit, atau judul PR, karena Jira membacanya sebagai kode lama proyek dan menautkannya ke kartu yang salah.
