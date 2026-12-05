<?php

/*
 * DATA DEMO CHIKUMI (untuk hosting / presentasi)
 * ------------------------------------------------
 * Membuat ulang SEMUA tabel (sama seperti migrate.php) lalu mengisi data contoh:
 * akun owner, kasir, 5 pelanggan, alamat, transaksi kasir, pesanan online (semua status),
 * pengeluaran, riwayat stok, dan isi keranjang. Tanggal transaksi dibuat mundur
 * mulai awal bulan (2 bulan lalu) sampai HARI INI saat skrip dijalankan.
 *
 * Cara pakai:
 *   php database/seed_demo.php                       -> langsung isi database dari .env (DATA LAMA TERHAPUS)
 *   php database/seed_demo.php --sql=chikumi-demo.sql -> hanya membuat file SQL untuk di-import (phpMyAdmin)
 *
 * Akun:  owner@chikumi.com / owner123,  kasir@chikumi.com / kasir123,
 *        5 pelanggan (lihat $pelanggan di bawah) / customer123
 */

date_default_timezone_set('Asia/Jakarta');
mt_srand(2026); // hasil acak tetap sama setiap dijalankan (mudah dicek ulang)

$fileSql = null;
foreach (array_slice($argv ?? [], 1) as $arg) {
    if (str_starts_with($arg, '--sql=')) {
        $fileSql = substr($arg, 6);
    }
}

// ---------------------------------------------------------------------------
// 1. Struktur tabel diambil langsung dari migrate.php agar selalu sama.
// ---------------------------------------------------------------------------
$migrate = file_get_contents(__DIR__.'/migrate.php');
preg_match_all('/\$pdo->exec\(([\'"])\s*(CREATE TABLE.*?)\1\);/s', $migrate, $cocok);
$createTables = array_map(fn ($sql) => rtrim(trim($sql), ';'), $cocok[2]);
if (count($createTables) < 10) {
    exit("Gagal membaca struktur tabel dari migrate.php\n");
}
$namaTabel = array_map(fn ($sql) => preg_match('/CREATE TABLE\s+`?(\w+)`?/', $sql, $m) ? $m[1] : null, $createTables);

// ---------------------------------------------------------------------------
// Helper
// ---------------------------------------------------------------------------
function acak(int $min, int $max): int
{
    return mt_rand($min, $max);
}

function pilihBobot(array $bobot)
{
    $sisa = mt_rand(1, array_sum($bobot));
    foreach ($bobot as $nilai => $b) {
        $sisa -= $b;
        if ($sisa <= 0) {
            return $nilai;
        }
    }

    return array_key_first($bobot);
}

function pilihSatu(array $daftar)
{
    return $daftar[mt_rand(0, count($daftar) - 1)];
}

function bulatkan(float $nilai, int $kelipatan): int
{
    return (int) (round($nilai / $kelipatan) * $kelipatan);
}

function waktu(DateTimeImmutable $t): string
{
    return $t->format('Y-m-d H:i:s');
}

$data = []; // nama tabel => daftar baris (array asosiatif, termasuk id)
$idBerikut = [];

function tambah(string $tabel, array $baris): int
{
    global $data, $idBerikut;
    $idBerikut[$tabel] = ($idBerikut[$tabel] ?? 0) + 1;
    $baris = ['id' => $idBerikut[$tabel]] + $baris;
    $data[$tabel][] = $baris;

    return $baris['id'];
}

$sekarang = new DateTimeImmutable('now');
$hariIni = $sekarang->setTime(0, 0);
$mulai = $hariIni->modify('first day of -2 months');
$awalData = $mulai->modify('-14 days')->setTime(8, 0);

// ---------------------------------------------------------------------------
// 2. Akun
// ---------------------------------------------------------------------------
$hash = fn (string $pw) => password_hash($pw, PASSWORD_BCRYPT);

$ownerId = tambah('users', [
    'name' => 'Owner Chikumi', 'email' => 'owner@chikumi.com', 'phone_number' => '081234567890',
    'password' => $hash('owner123'), 'role' => 'owner', 'remember_token' => null,
    'created_at' => waktu($awalData), 'updated_at' => waktu($awalData),
]);
$kasirId = tambah('users', [
    'name' => 'Kasir Chikumi', 'email' => 'kasir@chikumi.com', 'phone_number' => '081234567891',
    'password' => $hash('kasir123'), 'role' => 'cashier', 'remember_token' => null,
    'created_at' => waktu($awalData), 'updated_at' => waktu($awalData),
]);

$pwPelanggan = $hash('customer123');
$pelanggan = [
    // nama, email, no WA, alamat [label, detail, kecamatan, kode pos]
    ['Pelanggan Demo', 'customer@gmail.com', '089876543210', [
        ['Rumah', 'Jl. KH. Moh. Kholil No. 12, RT 02/RW 01', 'Bangkalan', '69112'],
        ['Kampus', 'Universitas Trunojoyo Madura, Jl. Raya Telang', 'Kamal', '69162'],
    ]],
    ['Siti Aminah', 'siti.aminah@gmail.com', '081330112201', [
        ['Rumah', 'Perum Griya Abadi Blok C-7', 'Burneh', '69121'],
    ]],
    ['Rizky Ramadhan', 'rizky.ramadhan@gmail.com', '081330112202', [
        ['Kos', 'Jl. Raya Telang Gg. Mawar No. 5 (Kos Hijau)', 'Kamal', '69162'],
    ]],
    ['Nurul Hidayah', 'nurul.hidayah@gmail.com', '081330112203', [
        ['Rumah', 'Jl. Trunojoyo No. 45, Kel. Demangan', 'Bangkalan', '69115'],
    ]],
    ['Ahmad Fauzi', 'ahmad.fauzi@gmail.com', '081330112204', [
        ['Kantor', 'Kantor Kecamatan Socah, Jl. Raya Socah', 'Socah', '69161'],
    ]],
];

$idPelanggan = [];
$alamatPesanan = []; // id pelanggan => teks alamat seperti hasil checkout
foreach ($pelanggan as $i => [$nama, $email, $hp, $alamatList]) {
    $daftar = $mulai->modify('-'.(10 - $i).' days')->setTime(19, 10 + $i * 7);
    $id = tambah('users', [
        'name' => $nama, 'email' => $email, 'phone_number' => $hp,
        'password' => $pwPelanggan, 'role' => 'customer', 'remember_token' => null,
        'created_at' => waktu($daftar), 'updated_at' => waktu($daftar),
    ]);
    $idPelanggan[] = $id;

    foreach ($alamatList as [$label, $detail, $kecamatan, $kodePos]) {
        $kota = "{$kecamatan}, Bangkalan, Jawa Timur";
        tambah('delivery_addresses', [
            'customer_id' => $id, 'label' => $label, 'recipient_name' => $nama, 'phone' => $hp,
            'detail' => $detail, 'city' => $kota, 'city_id' => null, 'postal_code' => $kodePos,
            'created_at' => waktu($daftar), 'updated_at' => waktu($daftar),
        ]);
        // Checkout memakai alamat terbaru; cukup simpan yang pertama sebagai alamat pesanan.
        $alamatPesanan[$id] ??= "{$nama} ({$hp}) — {$detail}, {$kota} {$kodePos}";
    }
}

// ---------------------------------------------------------------------------
// 3. Master data: titik asal, kurir, produk, ukuran, varian
// ---------------------------------------------------------------------------
$originId = tambah('shipping_origins', [
    'name' => 'Gerai Chikumi Pecinan',
    'address' => 'Pecinan, depan Toko Emas Wahyu Redjo, Demangan, Bangkalan',
    'is_active' => 1, 'created_at' => waktu($awalData), 'updated_at' => waktu($awalData),
]);
$kurirIds = [
    tambah('couriers', ['name' => 'Kurir Toko Chikumi', 'phone' => '081234567892', 'is_active' => 1,
        'created_at' => waktu($awalData), 'updated_at' => waktu($awalData)]),
    tambah('couriers', ['name' => 'Kurir Mitra Bangkalan', 'phone' => '081234567893', 'is_active' => 1,
        'created_at' => waktu($awalData), 'updated_at' => waktu($awalData)]),
];

$kategoriId = tambah('categories', ['name' => 'Chikumi Main Menu', 'created_at' => waktu($awalData)]);
$produkId = tambah('products', [
    'category_id' => $kategoriId, 'name' => 'Chikumi', 'description' => 'Ayam crispy lezat khas Chikumi',
    'image_url' => 'chikumi.jpg', 'is_active' => 1,
    'created_at' => waktu($awalData), 'updated_at' => waktu($awalData),
]);

$ukuran = [
    // target = produksi pagi biasa; kemarin/hari ini Large sengaja sedikit agar penanda stok menipis terlihat.
    // target_akhir: produksi 3 hari terakhir (2 = lusa kemarin, 1 = kemarin, 0 = hari ini).
    'Regular' => ['harga' => 20000, 'target' => 70, 'target_akhir' => [2 => 70, 1 => 70, 0 => 45], 'bobot' => 65],
    'Large' => ['harga' => 26000, 'target' => 40, 'target_akhir' => [2 => 18, 1 => 8, 0 => 4], 'bobot' => 35, 'sisa_akhir' => 3],
];
foreach ($ukuran as $nama => &$u) {
    $u['id'] = tambah('product_sizes', [
        'product_id' => $produkId, 'size_name' => $nama, 'base_price' => $u['harga'],
        'stock' => 0, 'min_stock' => 5, // stok akhir diisi setelah simulasi
        'created_at' => waktu($awalData), 'updated_at' => waktu($awalData),
    ]);
    $u['nama'] = $nama;
    $u['stok'] = 0;
}
unset($u);

$menuVarian = [
    // tipe, nama, tambahan harga, tersedia, bobot dipilih
    ['filling', 'Garlic Cream Cheese', 0, 1, 30],
    ['filling', 'Cream Cheese', 0, 1, 30],
    ['filling', 'Mentaiko', 0, 1, 25],
    ['filling', 'Tartar', 0, 1, 15],
    ['dipping_sauce', 'BBQ', 1000, 1, 30],
    ['dipping_sauce', 'Black Pepper', 1000, 1, 25],
    ['dipping_sauce', 'Korean Spicy', 1000, 1, 30],
    ['dipping_sauce', 'Teriyaki', 1000, 0, 15], // ditandai habis untuk contoh tampilan "habis"
    ['seasoning', 'BBQ', 0, 1, 35],
    ['seasoning', 'Sweetcorn', 0, 1, 35],
    ['seasoning', 'Extra Hot', 0, 1, 30],
];
$varian = ['filling' => [], 'dipping_sauce' => [], 'seasoning' => []];
foreach ($menuVarian as [$tipe, $nama, $harga, $tersedia, $bobot]) {
    $id = tambah('variants', [
        'product_id' => $produkId, 'type' => $tipe, 'name' => $nama, 'additional_price' => $harga,
        'is_available' => $tersedia, 'created_at' => waktu($awalData),
    ]);
    $varian[$tipe][$id] = ['id' => $id, 'nama' => $nama, 'harga' => $harga, 'bobot' => $bobot, 'tersedia' => $tersedia];
}

// Varian sesuai aturan: filling wajib 1; lalu dip 1 ATAU seasoning >= 1 ATAU tanpa keduanya.
function pilihVarian(bool $termasukHabis): array
{
    global $varian;
    $ambil = function (string $tipe) use ($termasukHabis) {
        global $varian;
        $opsi = array_filter($varian[$tipe], fn ($v) => $termasukHabis || $v['tersedia']);

        return $opsi[pilihBobot(array_map(fn ($v) => $v['bobot'], $opsi))];
    };

    $hasil = [$ambil('filling')];
    $jenis = pilihBobot(['dip' => 45, 'seasoning' => 40, 'polos' => 15]);
    if ($jenis === 'dip') {
        $hasil[] = $ambil('dipping_sauce');
    } elseif ($jenis === 'seasoning') {
        $pertama = $ambil('seasoning');
        $hasil[] = $pertama;
        if (mt_rand(1, 100) <= 35) {
            $lain = array_values(array_filter($varian['seasoning'], fn ($v) => $v['id'] !== $pertama['id'] && $v['tersedia']));
            $hasil[] = pilihSatu($lain);
        }
    }

    return $hasil;
}

// Satu baris pesanan: ukuran + varian + jumlah + harga (sama seperti PriceCalculator).
function buatItem(bool $termasukHabis): array
{
    global $ukuran;
    $u = $ukuran[pilihBobot(array_map(fn ($x) => $x['bobot'], $ukuran))];
    $v = pilihVarian($termasukHabis);
    $qty = pilihBobot([1 => 70, 2 => 22, 3 => 8]);
    $satuan = $u['harga'] + array_sum(array_column($v, 'harga'));

    return ['ukuran' => $u['nama'], 'varian' => $v, 'qty' => $qty, 'satuan' => $satuan, 'subtotal' => $satuan * $qty];
}

// ---------------------------------------------------------------------------
// 4. Simulasi harian: produksi pagi, transaksi kasir, pesanan online
// ---------------------------------------------------------------------------
$namaPembeli = ['Ayu', 'Budi', 'Citra', 'Dimas', 'Eka', 'Fitri', 'Gilang', 'Hana', 'Irfan', 'Jihan',
    'Kiki', 'Lina', 'Mamat', 'Nisa', 'Oki', 'Putri', 'Rani', 'Salsa', 'Tegar', 'Umar', 'Vivi', 'Yusuf'];
$nomorTerpakai = [];
$riwayat = []; // stock_histories (diurutkan waktu nanti)

function nomorUnik(string $awalan, DateTimeImmutable $t, int $digit): string
{
    global $nomorTerpakai;
    do {
        $nomor = $awalan.$t->format('ymdHis').'-'.mt_rand(10 ** ($digit - 1), 10 ** $digit - 1);
    } while (isset($nomorTerpakai[$nomor]));
    $nomorTerpakai[$nomor] = true;

    return $nomor;
}

function catatStok(string $namaUkuran, ?int $userId, string $tipe, int $qty, string $sumber, ?int $ref, ?string $catatan, DateTimeImmutable $t): void
{
    global $ukuran, $riwayat;
    $ukuran[$namaUkuran]['stok'] += $tipe === 'in' ? $qty : -$qty;
    if ($ukuran[$namaUkuran]['stok'] < 0) {
        throw new RuntimeException("Stok {$namaUkuran} minus pada ".waktu($t));
    }
    $riwayat[] = [
        'product_size_id' => $ukuran[$namaUkuran]['id'], 'user_id' => $userId, 'type' => $tipe,
        'quantity' => $qty, 'source' => $sumber, 'reference_id' => $ref, 'notes' => $catatan,
        'created_at' => waktu($t),
    ];
}

// Pastikan stok cukup; kurangi jumlah bila perlu. Null bila sama sekali tidak tersedia.
function sesuaikanStok(array $items): ?array
{
    global $ukuran;
    $sisa = array_map(fn ($u) => $u['stok'], $ukuran);
    $hasil = [];
    foreach ($items as $item) {
        $qty = min($item['qty'], $sisa[$item['ukuran']]);
        if ($qty < 1) {
            continue;
        }
        $sisa[$item['ukuran']] -= $qty;
        $item['qty'] = $qty;
        $item['subtotal'] = $item['satuan'] * $qty;
        $hasil[] = $item;
    }

    return $hasil ?: null;
}

$totalHari = (int) $mulai->diff($hariIni)->days + 1;
for ($h = 0; $h < $totalHari; $h++) {
    $tanggal = $mulai->modify("+{$h} days");
    $umur = $totalHari - 1 - $h; // 0 = hari ini
    $akhirPekan = (int) $tanggal->format('N') >= 6;
    $tren = 0.85 + 0.25 * ($h / max(1, $totalHari - 1)); // penjualan naik pelan-pelan

    // Produksi pagi (manual restock) sampai target.
    $pagi = $tanggal->setTime(8, mt_rand(30, 55));
    foreach ($ukuran as $nama => $u) {
        $target = $u['target_akhir'][$umur] ?? $u['target'];
        if ($u['stok'] < $target) {
            catatStok($nama, $ownerId, 'in', $target - $u['stok'], 'manual_restock', null, 'Produksi pagi', $pagi);
        }
    }

    // Jadwal kejadian hari ini.
    $batas = $umur === 0 ? $sekarang->modify('-5 minutes') : $tanggal->setTime(21, 0);
    $kejadian = [];
    $jumlahPos = (int) round(($akhirPekan ? acak(14, 22) : acak(9, 15)) * $tren);
    for ($i = 0; $i < $jumlahPos; $i++) {
        $kejadian[] = ['jenis' => 'pos', 'waktu' => $tanggal->setTime(acak(10, 20), acak(0, 59), acak(0, 59))];
    }
    if ($umur === 0) {
        // Hari ini: 7 pesanan online, waktunya rata sampai 40 menit lalu, agar semua status terisi.
        $awalOnline = $tanggal->setTime(10, 0)->getTimestamp();
        $akhirOnline = max($awalOnline, $sekarang->modify('-40 minutes')->getTimestamp());
        for ($i = 0; $i < 7; $i++) {
            $kejadian[] = ['jenis' => 'online', 'waktu' => (new DateTimeImmutable)->setTimestamp(
                (int) ($awalOnline + ($akhirOnline - $awalOnline) * ($i + mt_rand(1, 9) / 10) / 7)
            )];
        }
    } else {
        $jumlahOnline = (int) round(($akhirPekan ? acak(3, 6) : acak(2, 4)) * $tren);
        for ($i = 0; $i < $jumlahOnline; $i++) {
            $kejadian[] = ['jenis' => 'online', 'waktu' => $tanggal->setTime(acak(10, 20), acak(0, 59), acak(0, 59))];
        }
    }
    $kejadian = array_filter($kejadian, fn ($k) => $k['waktu'] <= $batas);
    usort($kejadian, fn ($a, $b) => $a['waktu'] <=> $b['waktu']);

    // Status pesanan hari ini ditentukan dari urutan: yang paling baru belum dibayar,
    // lalu diproses, siap, dan yang paling awal sudah selesai.
    $sisaOnlineHariIni = count(array_filter($kejadian, fn ($k) => $k['jenis'] === 'online'));

    $pengembalian = []; // stok kembali dari pesanan batal (diproses di akhir hari)

    foreach ($kejadian as $k) {
        $t = $k['waktu'];

        if ($k['jenis'] === 'pos') {
            $items = [];
            for ($n = pilihBobot([1 => 65, 2 => 28, 3 => 7]); $n > 0; $n--) {
                $items[] = buatItem(false);
            }
            if (! $items = sesuaikanStok($items)) {
                continue;
            }
            $total = array_sum(array_column($items, 'subtotal'));
            $metode = mt_rand(1, 100) <= 65 ? 'cash' : 'non_cash';
            $dibayar = $total;
            if ($metode === 'cash') {
                $kelipatan = pilihBobot([5000 => 45, 10000 => 35, 50000 => 15, 100000 => 5]);
                $dibayar = (int) (ceil($total / $kelipatan) * $kelipatan);
            }
            $petugas = mt_rand(1, 100) <= 90 ? $kasirId : $ownerId;
            $posId = tambah('pos_transactions', [
                'transaction_number' => nomorUnik('POS-', $t, 4), 'cashier_id' => $petugas,
                'customer_name' => mt_rand(1, 100) <= 55 ? pilihSatu($namaPembeli) : null,
                'total_amount' => $total, 'payment_method' => $metode, 'amount_paid' => $dibayar,
                'change_amount' => $dibayar - $total, 'status' => 'paid', 'created_at' => waktu($t),
            ]);
            $perUkuran = [];
            foreach ($items as $item) {
                $itemId = tambah('pos_transaction_items', [
                    'pos_transaction_id' => $posId, 'product_size_id' => $ukuran[$item['ukuran']]['id'],
                    'unit_price' => $item['satuan'], 'quantity' => $item['qty'], 'subtotal' => $item['subtotal'],
                ]);
                foreach ($item['varian'] as $v) {
                    tambah('pos_item_variants', ['pos_transaction_item_id' => $itemId, 'variant_id' => $v['id'], 'variant_price' => $v['harga']]);
                }
                $perUkuran[$item['ukuran']] = ($perUkuran[$item['ukuran']] ?? 0) + $item['qty'];
            }
            // Sama seperti TransactionController: satu riwayat stok per ukuran.
            ksort($perUkuran);
            foreach ($perUkuran as $nama => $qty) {
                catatStok($nama, $petugas, 'out', $qty, 'pos_transaction', $posId, null, $t);
            }

            continue;
        }

        // ----- Pesanan online -----
        $items = [];
        for ($n = pilihBobot([1 => 60, 2 => 32, 3 => 8]); $n > 0; $n--) {
            $items[] = buatItem(false);
        }
        if (! $items = sesuaikanStok($items)) {
            continue;
        }
        $pelangganId = pilihSatu($idPelanggan);
        $antar = mt_rand(1, 100) <= 60;
        $ongkir = $antar ? 5000 : 0;
        $subtotal = array_sum(array_column($items, 'subtotal'));

        if ($umur === 0) {
            $sisaOnlineHariIni--;
            $status = match (true) {
                $sisaOnlineHariIni === 0 => 'unpaid',
                $sisaOnlineHariIni <= 2 => 'processing',
                $sisaOnlineHariIni <= 4 => 'ready',
                default => 'completed',
            };
        } else {
            $status = pilihBobot($umur === 1
                ? ['completed' => 85, 'cancelled' => 15]
                : ['completed' => 88, 'cancelled' => 12]);
        }

        $dibayarPada = $t->modify('+'.acak(2, 12).' minutes');
        $siapPada = $dibayarPada->modify('+'.acak(10, 30).' minutes');
        $selesaiPada = $siapPada->modify('+'.acak(15, 60).' minutes');
        // Hari ini: jangan sampai waktunya melewati jam sekarang.
        if ($umur === 0) {
            if (in_array($status, ['completed'], true) && $selesaiPada > $sekarang) {
                $status = 'ready';
            }
            if (in_array($status, ['ready'], true) && $siapPada > $sekarang) {
                $status = 'processing';
            }
            if ($status === 'processing' && $dibayarPada > $sekarang) {
                $status = 'unpaid';
            }
        }
        $sudahBayar = in_array($status, ['processing', 'ready', 'completed'], true);
        $dikonfirmasi = $antar && in_array($status, ['ready', 'completed'], true);
        $diubah = match ($status) {
            'processing' => $dibayarPada,
            'ready' => $siapPada,
            'completed' => $selesaiPada,
            'cancelled' => $t->modify('+60 minutes'),
            default => $t,
        };

        $orderId = tambah('orders', [
            'order_number' => nomorUnik('CHKM-', $t, 3), 'customer_id' => $pelangganId,
            'delivery_method' => $antar ? 'courier' : 'pickup',
            'shipping_address' => $antar ? $alamatPesanan[$pelangganId] : null,
            'shipping_origin_id' => $dikonfirmasi ? $originId : null,
            'courier_id' => $dikonfirmasi ? pilihSatu($kurirIds) : null,
            'shipping_confirmed_at' => $dikonfirmasi ? waktu($siapPada) : null,
            'shipping_confirmed_by' => $dikonfirmasi ? $ownerId : null,
            'subtotal' => $subtotal, 'shipping_cost' => $ongkir, 'grand_total' => $subtotal + $ongkir,
            'status' => $status, 'snap_token' => null,
            'payment_type' => mt_rand(1, 100) <= 60 ? 'qris' : 'va',
            'paid_at' => $sudahBayar ? waktu($dibayarPada) : null,
            'created_at' => waktu($t), 'updated_at' => waktu($diubah),
        ]);
        foreach ($items as $item) {
            $itemId = tambah('order_items', [
                'order_id' => $orderId, 'product_size_id' => $ukuran[$item['ukuran']]['id'],
                'unit_price' => $item['satuan'], 'quantity' => $item['qty'], 'subtotal' => $item['subtotal'],
            ]);
            foreach ($item['varian'] as $v) {
                tambah('order_item_variants', ['order_item_id' => $itemId, 'variant_id' => $v['id'], 'variant_price' => $v['harga']]);
            }
            // Sama seperti OrderController::checkout: stok dipotong saat checkout.
            catatStok($item['ukuran'], $pelangganId, 'out', $item['qty'], 'online_order', $orderId, null, $t);
            if ($status === 'cancelled') {
                $pengembalian[] = [$item['ukuran'], $pelangganId, $item['qty'], $orderId, $diubah];
            }
        }
    }

    foreach ($pengembalian as [$nama, $userId, $qty, $orderId, $t]) {
        catatStok($nama, $userId, 'in', $qty, 'online_order', $orderId, 'Pembatalan pesanan', $t);
    }
}

// Contoh penanda stok menipis: sisa Large dibuat di bawah minimum lewat koreksi stok
// (kulit rusak saat produksi), dicatat sebagai pengurangan manual setelah transaksi terakhir.
foreach ($ukuran as $nama => $u) {
    if (isset($u['sisa_akhir']) && $u['stok'] > $u['sisa_akhir']) {
        catatStok($nama, $ownerId, 'out', $u['stok'] - $u['sisa_akhir'], 'manual_restock', null,
            'Koreksi stok: kulit rusak saat produksi', $sekarang->modify('-2 minutes'));
    }
}

// Stok akhir = hasil simulasi.
foreach ($data['product_sizes'] as &$baris) {
    foreach ($ukuran as $u) {
        if ($u['id'] === $baris['id']) {
            $baris['stock'] = $u['stok'];
            $baris['updated_at'] = waktu($sekarang);
        }
    }
}
unset($baris);

usort($riwayat, fn ($a, $b) => $a['created_at'] <=> $b['created_at']);
foreach ($riwayat as $r) {
    tambah('stock_histories', $r);
}

// ---------------------------------------------------------------------------
// 5. Pengeluaran usaha
// ---------------------------------------------------------------------------
for ($h = 0; $h < $totalHari; $h++) {
    $tgl = $mulai->modify("+{$h} days");
    $hari = (int) $tgl->format('j');
    $akhirBulan = (int) $tgl->format('t');
    $hariMinggu = (int) $tgl->format('N');
    $catat = function (string $kategori, string $judul, int $nominal, string $metode, ?string $catatan = null) use ($tgl, $ownerId) {
        $dibuat = $tgl->setTime(acak(7, 21), acak(0, 59));
        tambah('expenses', [
            'category' => $kategori, 'title' => $judul, 'amount' => $nominal,
            'expense_date' => $tgl->format('Y-m-d'), 'payment_method' => $metode, 'notes' => $catatan,
            'created_by' => $ownerId, 'created_at' => waktu($dibuat), 'updated_at' => waktu($dibuat),
        ]);
    };

    if (in_array($hariMinggu, [1, 4], true)) {
        $catat('raw_material', 'Belanja ayam fillet & tepung', bulatkan(acak(480000, 720000), 5000), 'cash', 'Pasar Bangkalan');
    }
    if ($hariMinggu === 2) {
        $catat('raw_material', 'Cream cheese, mentaiko & saus', bulatkan(acak(260000, 380000), 5000), 'transfer');
    }
    if (in_array($hari, [1, 15], true)) {
        $catat('packaging', 'Box, paper cup & kantong kemasan', bulatkan(acak(300000, 420000), 5000), 'transfer');
    }
    if ($hari === 5) {
        $catat('operational', 'Listrik & air gerai', bulatkan(acak(330000, 420000), 1000), 'qris');
    }
    if ($hari === 10) {
        $catat('operational', 'Gas LPG 3 tabung', bulatkan(acak(120000, 165000), 1000), 'cash');
    }
    if ($hari === 20) {
        $catat('operational', 'Internet & pulsa toko', 150000, 'transfer');
    }
    if ($hari === $akhirBulan) {
        $catat('salary', 'Gaji kasir', 1500000, 'transfer');
        $catat('salary', 'Gaji staf dapur', 1400000, 'transfer');
    }
    if ($hari === 25) {
        $catat('bonus', 'Bonus target penjualan bulanan', bulatkan(acak(200000, 300000), 25000), 'transfer');
    }
    if ($hariMinggu === 6 && mt_rand(1, 100) <= 50) {
        $catat('overtime', 'Lembur akhir pekan', 75000, 'cash', 'Antrean ramai sore');
    }
    if ($h === 18) {
        $catat('other', 'Servis freezer', 175000, 'cash');
    }
    if ($h === 47) {
        $catat('other', 'Cetak banner promo', 85000, 'qris');
    }
}

// ---------------------------------------------------------------------------
// 6. Isi keranjang pelanggan demo (agar halaman keranjang tidak kosong)
// ---------------------------------------------------------------------------
$v = fn (string $tipe, string $nama) => current(array_filter($varian[$tipe], fn ($x) => $x['nama'] === $nama))['id'];
$cart1 = tambah('carts', ['customer_id' => $idPelanggan[0], 'product_size_id' => $ukuran['Regular']['id'], 'quantity' => 2,
    'created_at' => waktu($sekarang), 'updated_at' => waktu($sekarang)]);
tambah('cart_item_variants', ['cart_id' => $cart1, 'variant_id' => $v('filling', 'Mentaiko')]);
tambah('cart_item_variants', ['cart_id' => $cart1, 'variant_id' => $v('dipping_sauce', 'Korean Spicy')]);
$cart2 = tambah('carts', ['customer_id' => $idPelanggan[0], 'product_size_id' => $ukuran['Large']['id'], 'quantity' => 1,
    'created_at' => waktu($sekarang), 'updated_at' => waktu($sekarang)]);
tambah('cart_item_variants', ['cart_id' => $cart2, 'variant_id' => $v('filling', 'Cream Cheese')]);
tambah('cart_item_variants', ['cart_id' => $cart2, 'variant_id' => $v('seasoning', 'Sweetcorn')]);
tambah('cart_item_variants', ['cart_id' => $cart2, 'variant_id' => $v('seasoning', 'BBQ')]);

// ---------------------------------------------------------------------------
// 7. Susun SQL
// ---------------------------------------------------------------------------
function nilaiSql($nilai): string
{
    if ($nilai === null) {
        return 'NULL';
    }
    if (is_int($nilai) || is_float($nilai)) {
        return (string) $nilai;
    }
    if (str_contains($nilai, '\\')) {
        throw new RuntimeException('Data tidak boleh mengandung backslash: '.$nilai);
    }

    return "'".str_replace("'", "''", $nilai)."'";
}

$urutanIsi = [
    'users', 'categories', 'products', 'variants', 'product_sizes', 'shipping_origins', 'couriers',
    'delivery_addresses', 'pos_transactions', 'pos_transaction_items', 'pos_item_variants',
    'orders', 'order_items', 'order_item_variants', 'stock_histories', 'expenses', 'carts', 'cart_item_variants',
];

$perintah = [];
$perintah[] = 'SET NAMES utf8mb4';
$perintah[] = "SET time_zone = '+07:00'";
$perintah[] = 'SET FOREIGN_KEY_CHECKS = 0';
foreach (array_reverse($namaTabel) as $tabel) {
    $perintah[] = "DROP TABLE IF EXISTS `{$tabel}`";
}
foreach ($createTables as $sql) {
    $perintah[] = $sql;
}
foreach ($urutanIsi as $tabel) {
    foreach (array_chunk($data[$tabel] ?? [], 300) as $potongan) {
        $kolom = '`'.implode('`, `', array_keys($potongan[0])).'`';
        $baris = array_map(fn ($b) => '('.implode(', ', array_map('nilaiSql', array_values($b))).')', $potongan);
        $perintah[] = "INSERT INTO `{$tabel}` ({$kolom}) VALUES\n".implode(",\n", $baris);
    }
}
$perintah[] = 'SET FOREIGN_KEY_CHECKS = 1';

$ringkasan = sprintf(
    "Periode %s s.d. %s | %d transaksi kasir | %d pesanan online | %d pengeluaran | stok akhir Regular %d, Large %d",
    $mulai->format('d-m-Y'), $hariIni->format('d-m-Y'),
    count($data['pos_transactions'] ?? []), count($data['orders'] ?? []), count($data['expenses'] ?? []),
    $ukuran['Regular']['stok'], $ukuran['Large']['stok']
);

if ($fileSql) {
    $isi = "-- Data demo Chikumi Bangkalan (dibuat ".$sekarang->format('d-m-Y H:i')." WIB oleh database/seed_demo.php)\n"
        ."-- {$ringkasan}\n"
        ."-- Import ke database KOSONG lewat phpMyAdmin (tab Import). Semua tabel lama dengan nama yang sama akan dihapus.\n"
        ."-- Akun: owner@chikumi.com/owner123, kasir@chikumi.com/kasir123, pelanggan (5 akun)/customer123\n\n"
        .implode(";\n\n", $perintah).";\n";
    file_put_contents($fileSql, $isi);
    echo "File SQL dibuat: {$fileSql}\n{$ringkasan}\n";
    exit(0);
}

require_once __DIR__.'/db.php';
foreach ($perintah as $sql) {
    $pdo->exec($sql);
}
echo "Data demo berhasil dimasukkan.\n{$ringkasan}\n";
