# Laporan Testing — [PPL-01] Dashboard Usaha Owner

- **Backlog**: [PPL-01] Dashboard Usaha Owner — Jira `CHIK-60` (berisi `CHIK-145` agregasi data dashboard, `CHIK-146` frontend dashboard & grafik, `CHIK-147` uji penerimaan dashboard); tiket testing `CHIK-147`
- **Aplikasi**: Chikumi (Laravel 13, PHP 8.3)
- **Kode yang diuji**: `main` commit `38dd083`. Subtask sudah merge: `CHIK-145` → PR #68 (`55ab40d`; commit `9fd71d4` agregasi stok ke endpoint dashboard), `CHIK-146` → PR #64 (`c6de6c7`; commit `3449b0c` tampilan dashboard & grafik, `54daf31` perbaikan ketersediaan stok, `7f143e2` rapikan indentasi). Pengujian di branch `CHIK-147-testing-dashboard`.
- **Laporan terkait**: `docs/LAPORAN-TESTING-AGREGASI-DASHBOARD.md` (uji regresi `CHIK-145`, 2026-11-26).
- **Scope (mapping tim)**:
  - `CHIK-145` — **agregasi**: `app/Http/Controllers/Owner/DashboardController.php` (`summary()`, `grafikBulanan()`), `app/Http/Controllers/Owner/ProductController.php` (`ketersediaan()`), route `GET /owner/api/dashboard`, pratinjau `GET /frontend/owner/api/dashboard`.
  - `CHIK-146` — **frontend**: `resources/views/owner/dashboard.blade.php` (kartu Omzet/Pengeluaran/Laba/Transaksi, filter periode, grafik batang Omzet vs Pengeluaran, tabel Kondisi Stok, sidebar/menu).
- **Metode**:
  1. **PHPUnit** `tests/Feature/DashboardOwnerTest.php` — 35 tes; setiap omzet, pengeluaran, laba, margin, transaksi, stok, dan grafik **dicocokkan dengan hitungan manual** (SQLite in-memory, waktu dipatok 2026-03-15).
  2. **Black-box API + MySQL** — 16 skenario dengan sesi owner; angka API dibandingkan dengan agregat SQL langsung di database `chikumi`, termasuk data sintetis “hari ini” dan skenario laba negatif. Semua data sintetis dihapus setelah uji.
  3. **Black-box browser** — halaman `/owner/dashboard`: kartu, grafik, tabel stok, filter Hari ini/Minggu ini/Bulan ini, menu, tautan stok, console, dan jaringan.
- **Terverifikasi**: 2026-11-29
- **Keterbatasan**: kartu Jira `CHIK-60`/`CHIK-147` tidak diakses dari mesin uji; kriteria penerimaan diturunkan dari judul backlog dan subtask. **Mohon Product Owner mengonfirmasi di kartu.** Desain Figma untuk `CHIK-146` tidak diakses, sehingga kecocokan visual dinilai dari struktur & perilaku halaman, bukan piksel. Zona waktu aplikasi masih `UTC` (lihat Catatan Lingkungan).

## Ringkasan

| Jenis | Total | Lulus | Gagal | Pass Rate |
|---|---|---|---|---|
| PHPUnit — agregasi, filter, laba, grafik, stok, hak akses (`DashboardOwnerTest`) | 35 | 35 | 0 | 100% |
| Black-box API + MySQL | 16 | 16 | 0 | 100% |
| Black-box browser | 14 | 13 | 1 perilaku | 93% |
| **Kriteria penerimaan (AC-1..AC-10)** | **10** | **9** | **1 dengan catatan** | **90%** |
| Regresi suite penuh | 361 | 361 | 0 | 100% |

**Hasil: LULUS DENGAN CATATAN.**

Dashboard menampilkan **omzet, pengeluaran, laba bersih, margin, jumlah transaksi, kondisi stok, dan grafik** dengan angka yang **cocok dengan hitungan manual**. Untuk November 2026: omzet **Rp 4.420.000** (kasir Rp 3.413.000 dari 83 transaksi + online Rp 1.007.000 dari 25 transaksi), pengeluaran **Rp 196.500,75**, laba bersih **Rp 4.223.499,25**, margin **95,6%**, total **108 transaksi**. Angka itu identik di API dashboard, kartu laporan laba-rugi, dan rekap pendapatan. Uji sintetis “hari ini” (POS Rp 50.000 + pesanan Rp 30.000 + pengeluaran Rp 20.000) juga cocok: omzet Rp 80.000, pengeluaran Rp 20.000, laba Rp 60.000, margin 75%, 2 transaksi (1 kasir + 1 online).

Catatan utama: **(1) filter periode tidak memengaruhi grafik** — saat “Minggu ini” dipilih kartu berubah menjadi Rp 0 / Rp 196.501 / −Rp 196.501, tetapi grafik tetap menampilkan omzet bulan berjalan (Rp 1,36 jt / Rp 1,76 jt / Rp 1,30 jt) tanpa label periode; **(2) label minggu ke-5 Februari salah** (`29-28 Feb`) karena bucket `[29, akhir bulan]` tidak menangani Februari 28 hari; **(3) laba negatif tidak dibedakan** — tampil “Rp -196.501” dengan warna teks biasa. Tidak ada kegagalan perhitungan.

## Kriteria Penerimaan yang Diuji

Kartu Jira `CHIK-60`/`CHIK-147` tidak diakses dari mesin uji; kriteria diturunkan dari judul backlog dan subtask. **Mohon Product Owner mengonfirmasi di kartu.**

| Kode | Kriteria | Hasil | Bukti |
|---|---|---|---|
| AC-1 | Kartu **Omzet** = POS lunas + pesanan online berbayar non-batal, dengan rincian kasir/online | ✅ Lulus | U-10..U-14, API-01, UI-02 |
| AC-2 | Kartu **Pengeluaran** menjumlahkan seluruh kategori pada periode | ✅ Lulus | U-16, U-17, API-01, UI-02 |
| AC-3 | **Laba bersih** = omzet − pengeluaran, plus **margin** | ✅ Lulus | U-18..U-21, API-01, API-09, UI-02 |
| AC-4 | Kartu **Transaksi** menghitung total, kasir, dan online | ✅ Lulus | U-15, API-01, UI-02, UI-08 |
| AC-5 | **Kondisi Stok**: ringkasan aman/menipis/habis + daftar komponen yang perlu disiapkan | ✅ Lulus | U-29..U-31, API-11, UI-04 |
| AC-6 | **Grafik Omzet vs Pengeluaran** per minggu dalam bulan berjalan | ✅ Lulus | U-23..U-28, API-05, UI-03 |
| AC-7 | **Filter periode** Hari ini / Minggu ini / Bulan ini mengubah kartu | ✅ Lulus | U-05..U-09, API-02, API-03, UI-05..UI-07 |
| AC-8 | Dashboard **khusus owner**; tamu, kasir, dan pelanggan ditolak | ✅ Lulus | U-01, U-02, API-04, API-06 |
| AC-9 | Angka dashboard **konsisten** dengan laporan laba-rugi & rekap pendapatan | ✅ Lulus | U-32, U-33, API-08 |
| AC-10 | Tampilan frontend: kartu, grafik, tabel stok, filter, menu, tautan stok | ✅ Lulus dengan catatan | UI-01..UI-14; catatan P-01, P-03, P-11 |

## Data Uji

**Dataset PHPUnit (SQLite in-memory)**: 1 owner, 1 kasir, 1 pelanggan; tabel `expenses`, `orders`, `order_items`; data produk dari trait `MenyiapkanDataChikumi` (3 ukuran, 8 varian); waktu dipatok `2026-03-15` (Minggu) agar periode & grafik deterministik.

**Data nyata** (database `chikumi`): 216 transaksi kasir (215 `paid`, 1 `cancelled`), 78 pesanan online (66 `completed` berbayar, 3 `processing` dengan 2 berbayar, 3 `unpaid`, 6 `cancelled`), 4 pengeluaran.

| Item | Nilai |
|---|---|
| November 2026 — omzet | **Rp 4.420.000** (POS Rp 3.413.000 / 83 trx; online Rp 1.007.000 / 25 trx) |
| November 2026 — pengeluaran | **Rp 196.500,75** (operasional Rp 75.000, kemasan Rp 120.000, lainnya Rp 1.500,75) |
| November 2026 — laba | Laba bersih **Rp 4.223.499,25**; margin **95,6%**; total **108 transaksi** |
| Grafik November | 1–7: Rp 1.360.500 / Rp 0; 8–14: Rp 1.764.000 / Rp 0; 15–21: Rp 1.295.500 / Rp 0; 22–28: Rp 0 / Rp 196.500,75; 29–30: Rp 0 / Rp 0 |
| Minggu 23–29 Nov | Tidak ada transaksi; pengeluaran Rp 196.500,75 (25 Nov) → omzet Rp 0, laba **−Rp 196.500,75**, margin 0% |
| Stok nyata | 6 komponen aman, 0 menipis, 0 habis; tabel menampilkan 1 saran restock (Regular 19 pcs, saran +3) |
| Data sintetis 29 Nov | POS `QA-DASH-POS` Rp 50.000, pesanan `QA-DASH-ORD` Rp 30.000, pengeluaran `QA DASH EXP` Rp 20.000 — **dihapus setelah uji** |

Akun uji: `owner@chikumi.com`/`owner123`, `kasir@chikumi.com`/`kasir123`, `customer@gmail.com`/`customer123`.

## Tabel Test Case

### A. PHPUnit (`tests/Feature/DashboardOwnerTest.php`)

Hasil: **35 passed, 171 assertions**.

| ID | Skenario | Hasil Diharapkan | Status |
|---|---|---|---|
| U-01 | Tamu membuka halaman & API dashboard | Halaman 302 ke `/login`; API JSON 401 | ✅ Pass |
| U-02 | Kasir & pelanggan membuka dashboard | API 403; halaman dialihkan ke beranda | ✅ Pass |
| U-03 | Owner membuka halaman dashboard | 200; kartu, grafik, tabel stok, dan tombol periode dirender | ✅ Pass |
| U-04 | Struktur JSON | Memuat `omzet`, `omzet_kasir`, `omzet_online`, `pengeluaran`, `laba`, `margin`, `transaksi{total,kasir,online}`, `stok{ringkasan,produk,varian}`, `grafik{label,omzet,pengeluaran}` | ✅ Pass |
| U-05 | Tanpa parameter | Periode default `bulan` | ✅ Pass |
| U-06 | `periode=hari` | Hanya transaksi & pengeluaran hari ini; kemarin tidak dihitung | ✅ Pass |
| U-07 | `periode=minggu` | Senin–Minggu (9–15 Maret); tanggal 8 & 16 tidak dihitung | ✅ Pass |
| U-08 | `periode=bulan` | 1–31 Maret; 28 Feb & 1 Apr tidak dihitung | ✅ Pass |
| U-09 | `periode=triwulan` (tidak dikenal) | Diperlakukan seperti `bulan` | ✅ Pass |
| U-10 | POS `paid` Rp 100.000 + POS `cancelled` Rp 900.000 | Omzet Rp 100.000; 1 transaksi kasir | ✅ Pass |
| U-11 | Pesanan `completed` & `processing` berbayar; `unpaid` & `cancelled` | Hanya yang berbayar non-batal; omzet Rp 80.000; 2 transaksi online | ✅ Pass |
| U-12 | POS Rp 100.000 + pesanan Rp 50.000 | `omzet` Rp 150.000; kasir Rp 100.000; online Rp 50.000 | ✅ Pass |
| U-13 | Pesanan subtotal Rp 50.000 + ongkir Rp 10.000 | Omzet memakai `grand_total` Rp 60.000 | ⚠️ Perilaku (P-04) |
| U-14 | Pesanan dibuat 28 Feb, dibayar 1 Mar | Masuk Februari (mengikuti `created_at`) | ⚠️ Perilaku (P-05) |
| U-15 | 2 POS lunas + 1 POS batal + 1 pesanan | Total 3; kasir 2; online 1 | ✅ Pass |
| U-16 | Pengeluaran 1 Mar, 28 Feb, 1 Apr | Hanya Rp 10.000 (1 Mar) yang dihitung | ✅ Pass |
| U-17 | Tujuh kategori pengeluaran | `pengeluaran` Rp 280.000 | ✅ Pass |
| U-18 | Omzet Rp 500.000, pengeluaran Rp 125.000 | Laba Rp 375.000 | ✅ Pass |
| U-19 | Omzet Rp 300.000, pengeluaran Rp 100.000 | Laba Rp 200.000; margin 66,7% | ✅ Pass |
| U-20 | Omzet 0, pengeluaran Rp 50.000 | Laba −Rp 50.000; margin 0% | ✅ Pass |
| U-21 | Omzet Rp 100.000, pengeluaran Rp 250.000 | Laba −Rp 150.000; margin −150% | ✅ Pass |
| U-22 | Tanpa transaksi & pengeluaran | Semua nilai 0 | ✅ Pass |
| U-23 | Grafik Maret | 5 label: `1-7 Mar`, `8-14 Mar`, `15-21 Mar`, `22-28 Mar`, `29-31 Mar` | ✅ Pass |
| U-24 | Omzet & pengeluaran per minggu | `[15.000, 35.000, 55.000, 75.000, 95.000]` dan `[1.000, 2.000, 3.000, 4.000, 5.000]`; total = omzet bulan | ✅ Pass |
| U-25 | Grafik saat filter `hari`/`minggu` | Tetap 5 minggu bulan berjalan | ⚠️ Perilaku (P-01) |
| U-26 | Grafik Februari 2026 (28 hari) | Label ke-5 `29-28 Feb`, bucket kosong | ❌ Label salah (P-02) |
| U-27 | Grafik April (30 hari) | Label ke-5 `29-30 Apr` | ✅ Pass |
| U-28 | Label bulan Oktober | Memakai `Oct` (bahasa Inggris) | ⚠️ Perilaku (P-13) |
| U-29 | Ringkasan stok | Total 11; aman 9; menipis 1; habis 1; ukuran Large `menipis` (3 < 5) | ✅ Pass |
| U-30 | `stok` dashboard vs `/owner/api/produk/ketersediaan` | Identik | ✅ Pass |
| U-31 | Produk dinonaktifkan | Status semua ukurannya `habis` | ✅ Pass |
| U-32 | Dashboard vs laporan laba-rugi | Omzet, pengeluaran, laba, transaksi identik | ✅ Pass |
| U-33 | Dashboard vs rekap pendapatan harian | Omzet, pengeluaran, laba, transaksi identik | ✅ Pass |
| U-34 | Pratinjau `/frontend/owner/*` tanpa login | API 200 dengan data; halaman 200 | ✅ Pass (bocor → P-09) |
| U-35 | Pengeluaran Rp 1.500,75 | Nilai desimal tidak hilang; laba Rp 98.499,25 | ✅ Pass |

### B. Black-box API + MySQL

| ID | Skenario | Hasil Nyata | Status |
|---|---|---|---|
| API-01 | `GET /owner/api/dashboard?periode=bulan` | Omzet Rp 4.420.000; kasir Rp 3.413.000; online Rp 1.007.000; pengeluaran Rp 196.500,75; laba Rp 4.223.499,25; margin 95,6; transaksi 108 (83/25) | ✅ Pass |
| API-02 | `?periode=minggu` (23–29 Nov) | Omzet Rp 0; pengeluaran Rp 196.500,75; laba −Rp 196.500,75; margin 0; transaksi 0 | ✅ Pass |
| API-03 | `?periode=hari` (29 Nov) | Semua kartu 0 | ✅ Pass |
| API-04 | Tanpa parameter | Default `bulan`; nilai sama dengan API-01 | ✅ Pass |
| API-05 | Grafik November | Label `1-7 Nov`..`29-30 Nov`; omzet `1.360.500 / 1.764.000 / 1.295.500 / 0 / 0`; pengeluaran `0 / 0 / 0 / 196.500,75 / 0` | ✅ Pass |
| API-06 | Tamu membuka halaman & API | Halaman 302 ke `/login`; API tanpa `Accept: application/json` 302, dengan JSON 401 | ✅ Pass |
| API-07 | Login kasir membuka halaman & API owner | Halaman 302 ke beranda; API 403 | ✅ Pass |
| API-08 | Dashboard vs laporan laba-rugi vs rekap November | Ketiganya: omzet 4.420.000; pengeluaran 196.500,75; laba 4.223.499,25; transaksi 108 | ✅ Pass |
| API-09 | Data sintetis hari ini (POS 50.000 + pesanan 30.000 + pengeluaran 20.000) | Omzet Rp 80.000; pengeluaran Rp 20.000; laba Rp 60.000; margin 75; transaksi 2 (1/1) | ✅ Pass |
| API-10 | Hapus data sintetis | Hari ini kembali 0; bulan kembali Rp 4.420.000 / Rp 4.223.499,25 | ✅ Pass |
| API-11 | Stok dari API | `ringkasan` 6 aman / 0 menipis / 0 habis; `produk` & `varian` terisi | ✅ Pass |
| API-12 | Agregat SQL acuan November | POS 83 / Rp 3.413.000; online 25 / Rp 1.007.000; pengeluaran 4 / Rp 196.500,75 — **cocok** | ✅ Pass |
| API-13 | Ongkir dalam omzet online November | Rp 95.000 dari total online Rp 1.007.000 (seluruh data: Rp 250.000) | ⚠️ Perilaku (P-04) |
| API-14 | Pratinjau `/frontend/owner/api/dashboard` tanpa login | 200; omzet Rp 4.420.000; laba Rp 4.223.499,25; transaksi 108 | ✅ Pass (bocor → P-09) |
| API-15 | Pratinjau `/frontend/owner/dashboard` tanpa login | 200; memuat `cardOmzet` dan `API_BASE` | ✅ Pass (bocor → P-09) |
| API-16 | `periode=triwulan` | Diperlakukan `bulan`; nilai sama dengan API-01 | ✅ Pass |

### C. Black-box browser

| ID | Skenario | Hasil Nyata | Status |
|---|---|---|---|
| UI-01 | Login owner, buka `/owner/dashboard` | Halaman 200; kartu, grafik, tabel stok tampil; console 0 error | ✅ Pass |
| UI-02 | Kartu Bulan ini | Omzet Rp 4.420.000 (Kasir Rp 3.413.000 · Online Rp 1.007.000); Pengeluaran Rp 196.501; Laba Rp 4.223.499; Margin 95,6%; Transaksi 108 (83 · 25) | ✅ Pass |
| UI-03 | Grafik November | 5 kelompok; tinggi omzet 77% / 100% / 73% / 0% / 0%; pengeluaran 0% / 0% / 0% / 11% / 0% | ✅ Pass |
| UI-04 | Kondisi stok | 6 aman / 0 menipis / 0 habis; tabel menampilkan `Chikumi Original Box Regular 19 pcs +3 pcs ● Perlu Restock` | ✅ Pass (catatan P-11) |
| UI-05 | Klik “Minggu ini” | Omzet Rp 0; Pengeluaran Rp 196.501; Laba **Rp -196.501**; Margin 0%; Transaksi 0; tombol aktif berpindah | ✅ Pass (format → P-03) |
| UI-06 | Klik “Hari ini” | Semua kartu Rp 0; tombol aktif berpindah | ✅ Pass |
| UI-07 | Kembali “Bulan ini” | Nilai November kembali seperti UI-02 | ✅ Pass |
| UI-08 | Data sintetis hari ini, klik “Hari ini” | Omzet Rp 80.000; Pengeluaran Rp 20.000; Laba Rp 60.000; Margin 75%; Transaksi 2 (1 · 1) | ✅ Pass |
| UI-09 | Hapus data sintetis, klik ulang | Hari ini kembali Rp 0; Bulan ini kembali Rp 4.420.000 / Rp 4.223.499 | ✅ Pass |
| UI-10 | Warna laba negatif | Teks `Rp -196.501` tetap warna gelap biasa (bukan merah) | ⚠️ Catatan (P-03) |
| UI-11 | Console & jaringan saat ganti periode | 4 panggilan `/owner/api/dashboard?periode=...`; semua 200; 0 error console | ✅ Pass |
| UI-12 | Grafik saat filter bukan “Bulan ini” | Grafik tetap menampilkan omzet bulan berjalan; tidak ada label periode | ⚠️ Perilaku (P-01) |
| UI-13 | Menu mobile/tablet | Klik “Menu” membuka sidebar + overlay; klik overlay menutup | ✅ Pass |
| UI-14 | Tautan “Lihat Produk & Stok” | Mengarah ke `/owner/stok` | ✅ Pass |

## Temuan

| ID | Tingkat | Temuan | Rekomendasi | Status |
|---|---|---|---|---|
| P-01 | **Sedang** | **Filter periode tidak memengaruhi grafik.** `grafikBulanan()` selalu memakai `now()->startOfMonth()`–`endOfMonth()`. Saat “Minggu ini” dipilih, kartu menampilkan omzet Rp 0 / pengeluaran Rp 196.501 / laba −Rp 196.501, tetapi grafik tetap menampilkan omzet bulan berjalan (Rp 1,36 jt / Rp 1,76 jt / Rp 1,30 jt). Tidak ada teks yang menjelaskan grafik selalu bulanan. | Buat grafik mengikuti filter (harian/mingguan/bulanan), atau beri judul “Grafik bulan berjalan” dan nonaktifkan/redamkan saat filter lain dipilih. | ⚠️ Perlu perbaikan UX |
| P-02 | **Rendah** | **Label minggu ke-5 Februari salah.** `grafikBulanan()` memakai bucket `[29, (int) $akhir->day]`. Untuk Februari 2026 (28 hari) bucket menjadi `29-28 Feb`; `Carbon::day(29)` meluap ke 1 Maret sehingga bucket kosong dan label menyesatkan. Data 28 Feb tetap masuk bucket `22-28`, jadi total bulan tidak salah. | Bentuk bucket berdasarkan akhir bulan: `[[1,7],[8,14],[15,21],[22,28]]`, lalu tambahkan `[29, $akhir->day]` hanya bila `$akhir->day >= 29`. | ⚠️ Perlu perbaikan |
| P-03 | **Rendah** | **Laba negatif tidak dibedakan dan format tandanya tidak konsisten.** Kartu menulis `Rp -196.501` dengan warna teks biasa, sedangkan halaman laporan memakai gaya `− Rp`. Kerugian tidak langsung terlihat sebagai peringatan. | Pakai satu formatter (`abs()` + awalan `−` sekali) dan beri warna merah saat laba < 0. Berlaku untuk kartu dashboard. | ⚠️ Saran |
| P-04 | **Rendah** | **Omzet online memakai `grand_total` termasuk ongkir.** November: omzet online Rp 1.007.000 memuat ongkir Rp 95.000; seluruh data Rp 250.000. Tidak ada kategori pengeluaran ongkir/kurir, sehingga laba bisa lebih tinggi dari sebenarnya bila biaya kurir tidak dicatat. | Gunakan `subtotal` untuk perhitungan laba, atau tambahkan kategori pengeluaran “Ongkos Kirim” dan pastikan tercatat. | ⚠️ Saran |
| P-05 | **Rendah** | **Pesanan online diakui pada `created_at`, bukan `paid_at`.** Pesanan yang dibuat 28 Februari dan dibayar 1 Maret dihitung sebagai omzet Februari. Perilaku ini sama dengan rekap pendapatan & laba rugi dan belum ada catatan di UI. | Gunakan `paid_at` sebagai tanggal pengakuan pendapatan, atau beri catatan “omzet dihitung berdasarkan tanggal pesanan dibuat”. | ⚠️ Saran |
| P-06 | **Info** | **Grafik hanya menampilkan tinggi relatif.** Tidak ada nilai nominal, tooltip, atau label aksesibilitas; nilai di bawah 0,5% dari maksimum dibulatkan menjadi `height: 0%` sehingga hilang. | Tambahkan nilai/tooltip, `aria-label` per batang, dan tinggi minimum 2px untuk nilai > 0. | ℹ️ Catatan |
| P-07 | **Info** | **Teks kaki masih “pada contoh ini”.** `*Laba bersih pada contoh ini dihitung dari omzet dikurangi pengeluaran.` adalah copy prototipe, padahal data sudah nyata. | Ubah menjadi “Laba bersih = omzet − seluruh pengeluaran” dan hilangkan kata “contoh”. | ℹ️ Catatan |
| P-08 | **Info** | **Stok diambil dua kali.** Response dashboard sudah memuat `data.stok`, tetapi halaman juga memanggil `/owner/api/produk/ketersediaan`; `MovingAverage::harian()` dihitung dua kali per muat. | Gunakan `data.stok` dari response dashboard, atau keluarkan `stok` dari response bila halaman tetap memakai endpoint terpisah. | ℹ️ Catatan |
| P-09 | **Sedang** | **Pratinjau publik membuka dashboard keuangan tanpa login.** `GET /frontend/owner/dashboard` dan `/frontend/owner/api/dashboard` mengembalikan omzet, pengeluaran, laba, dan stok tanpa autentikasi. Pola ini sama dengan temuan PPL-02/PPL-04; mungkin memang route demo, tetapi data keuangan terbuka. | Konfirmasi ke PO; bila bukan untuk demo publik, lindungi route `/frontend/owner/*` atau batasi datanya. | ⚠️ Perlu keputusan |
| P-10 | **Info** | **Zona waktu aplikasi `UTC`, koneksi MySQL `+07:00`.** Semua batas periode memakai `now()` (UTC). Pada 00.00–06.59 WIB tanggal 1, “Bulan ini” masih bulan sebelumnya; “Hari ini” juga bergeser 7 jam. Belum diuji dengan mengubah jam sistem. | Setel `APP_TIMEZONE=Asia/Jakarta` dan uji ulang di batas hari/minggu/bulan. | ℹ️ Catatan |
| P-11 | **Info** | **Komponen “aman” bisa tampil “Perlu Restock”.** Ringkasan menyatakan 6 komponen aman, tetapi tabel menampilkan Regular 19 pcs (min 8) dengan status “Perlu Restock” karena saran moving average +3. Bisa disalahartikan sebagai stok di bawah minimum. | Bedakan label “Di bawah minimum” vs “Prediksi restock”, atau pindahkan saran prediksi ke kolom terpisah. | ℹ️ Catatan |
| P-12 | **Info** | **Tidak ada status loading/error.** Saat fetch gagal, kartu tetap “Rp 0” dan hanya `console.error`; pengguna tidak tahu data gagal dimuat. | Tambahkan skeleton/loading dan banner error dengan tombol coba lagi. | ℹ️ Catatan |
| P-13 | **Info** | **Label bulan grafik berbahasa Inggris.** `format('M')` menghasilkan `Oct`, `May`, `Aug`, `Dec`, sedangkan UI lain berbahasa Indonesia (`Okt`, `Mei`, `Agu`, `Des`). | Gunakan locale `id` atau pemetaan nama bulan Indonesia. | ℹ️ Catatan |
| P-14 | **Info** | **Pembulatan sen di kartu.** `rp()` memakai `Math.round`; pengeluaran Rp 196.500,75 tampil “Rp 196.501” dan laba Rp 4.223.499,25 tampil “Rp 4.223.499”. Nilai API tetap presisi. | Bila sen memang relevan, tampilkan 2 desimal; bila tidak, bulatkan juga nilai API agar konsisten. | ℹ️ Catatan |

## Catatan Lingkungan

- Seluruh perubahan data uji dilakukan langsung di MySQL `chikumi` dan **dipulihkan** setelah pengujian. Kondisi akhir:
  ```
  pos_transactions : 216 baris (215 paid, 1 cancelled)
  orders           : 78 baris
  expenses         : 4 baris (Rp 196.500,75)
  baris QA-*       : 0
  ```
- Data sintetis `QA-DASH-POS` (POS Rp 50.000), `QA-DASH-ORD` (pesanan Rp 30.000), dan `QA DASH EXP` (pengeluaran Rp 20.000) sudah dihapus; API & kartu kembali ke nilai November semula.
- Aset frontend memakai build yang sudah ada (`public/build/assets/app-B8P1dEhm.css`); tidak ada kelas Tailwind baru pada CHIK-145/CHIK-146.
- Aplikasi berjalan di `http://127.0.0.1:8000` (php artisan serve) dengan MySQL 8.4.3.
- Pengujian browser memakai lebar viewport tablet (~984 CSS px): sidebar tersembunyi, header Menu tampil, kartu 4 kolom. Layout desktop ≥1024 px dan ponsel sempit tidak diuji terpisah; kelas responsif (`lg:*`, `grid-cols-2 md:grid-cols-4`) sudah ada di markup.
- **Zona waktu**: `APP_TIMEZONE` tidak diset (default `UTC`), sedangkan koneksi MySQL memakai `+07:00` (`config/database.php`). Lihat P-10.

## Cara Menjalankan Ulang

**Prasyarat**: PHP 8.3+, Composer, MySQL untuk uji data nyata.

1. **Tes otomatis (SQLite in-memory, tanpa MySQL):**
   ```
   php artisan test --filter=DashboardOwnerTest
   ```
   Diharapkan `35 passed, 171 assertions`.
2. **Regresi penuh:**
   ```
   php artisan test
   ```
   Diharapkan `361 passed, 1.457 assertions`.
3. **Uji manual di browser** (login `owner@chikumi.com`/`owner123`):
   - Buka **Dashboard**. Untuk November 2026, kartu harus: Omzet **Rp 4.420.000** (Kasir Rp 3.413.000 · Online Rp 1.007.000), Pengeluaran **Rp 196.501**, Laba **Rp 4.223.499**, Margin **95,6%**, Transaksi **108** (Kasir 83 · Online 25).
   - Grafik: `1-7 Nov` Rp 1.360.500, `8-14 Nov` Rp 1.764.000, `15-21 Nov` Rp 1.295.500, `22-28 Nov` pengeluaran Rp 196.500,75, `29-30 Nov` kosong.
   - Klik **Minggu ini** → omzet Rp 0, pengeluaran Rp 196.501, laba Rp -196.501 (reproduksi P-03); grafik tetap bulanan (reproduksi P-01).
   - Klik **Hari ini** → semua kartu Rp 0.
   - Tabel **Kondisi Stok** menampilkan ringkasan 6 aman / 0 menipis / 0 habis dan satu baris saran restock Regular.
4. **Reproduksi P-02** (label Februari): jalankan `php artisan test --filter=test_grafik_bulan_februari_memakai_label_29_28`; atau set waktu sistem ke Februari 2026 dan buka dashboard.
