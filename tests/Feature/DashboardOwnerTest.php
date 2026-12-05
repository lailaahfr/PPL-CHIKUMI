<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\MenyiapkanDataChikumi;
use Tests\TestCase;

/**
 * [CHIK-147] Uji penerimaan dashboard usaha owner (PPL-01).
 *
 * Cakupan CHIK-145 (agregasi omzet, pengeluaran, laba, transaksi, stok) dan
 * CHIK-146 (frontend kartu, filter periode, grafik, tabel stok).
 *
 * Semua nominal dihitung manual per tanggal agar hasil query tidak sekadar
 * "tidak error", tetapi angkanya benar.
 */
class DashboardOwnerTest extends TestCase
{
    use MenyiapkanDataChikumi;

    private User $owner;

    private User $kasir;

    private User $pelanggan;

    private array $data;

    private int $urutan = 0;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::create(2026, 3, 15, 10, 0, 0));

        $this->buatSkemaChikumi();
        $this->data = $this->buatDataChikumi();

        $this->owner = User::create([
            'name' => 'Owner Uji',
            'email' => 'owner.dashboard@gmail.com',
            'phone_number' => '081200000041',
            'password' => 'rahasia123',
            'role' => 'owner',
        ]);
        $this->kasir = $this->buatKasir();
        $this->pelanggan = $this->buatPelanggan();

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->string('category');
            $table->string('title');
            $table->decimal('amount', 12, 2);
            $table->date('expense_date');
            $table->string('payment_method')->default('cash');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->foreignId('customer_id');
            $table->string('delivery_method');
            $table->text('shipping_address')->nullable();
            $table->decimal('subtotal', 12, 2);
            $table->decimal('shipping_cost', 12, 2)->default(0);
            $table->decimal('grand_total', 12, 2);
            $table->string('status')->default('unpaid');
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id');
            $table->foreignId('product_size_id');
            $table->decimal('unit_price', 12, 2);
            $table->integer('quantity');
            $table->decimal('subtotal', 12, 2);
        });
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    // ---------- Pembantu data ----------

    private function transaksiKasir(float $nominal, string $waktu, string $status = 'paid'): void
    {
        $this->urutan++;

        DB::table('pos_transactions')->insert([
            'transaction_number' => 'POS-DASH-'.$this->urutan,
            'cashier_id' => $this->kasir->id,
            'total_amount' => $nominal,
            'payment_method' => 'cash',
            'amount_paid' => $nominal,
            'change_amount' => 0,
            'status' => $status,
            'created_at' => $waktu,
        ]);
    }

    private function pesananOnline(
        float $subtotal,
        string $waktu,
        string $status = 'completed',
        bool $sudahDibayar = true,
        float $ongkir = 0
    ): void {
        $this->urutan++;

        DB::table('orders')->insert([
            'order_number' => 'ORD-DASH-'.$this->urutan,
            'customer_id' => $this->pelanggan->id,
            'delivery_method' => $ongkir > 0 ? 'delivery' : 'pickup',
            'subtotal' => $subtotal,
            'shipping_cost' => $ongkir,
            'grand_total' => $subtotal + $ongkir,
            'status' => $status,
            'paid_at' => $sudahDibayar ? $waktu : null,
            'created_at' => $waktu,
        ]);
    }

    private function pengeluaran(float $nominal, string $tanggal, string $kategori = 'operational'): void
    {
        $this->urutan++;

        DB::table('expenses')->insert([
            'category' => $kategori,
            'title' => 'Pengeluaran uji '.$this->urutan,
            'amount' => $nominal,
            'expense_date' => $tanggal,
            'payment_method' => 'cash',
            'created_at' => $tanggal.' 08:00:00',
        ]);
    }

    private function ringkasan(string $query = 'periode=bulan'): array
    {
        return $this->actingAs($this->owner)
            ->getJson('/owner/api/dashboard?'.$query)
            ->assertOk()
            ->json('data');
    }

    // ---------- Hak akses ----------

    public function test_tamu_dialihkan_ke_login_untuk_halaman_dan_api(): void
    {
        $this->get('/owner/dashboard')->assertRedirect(route('login'));
        $this->getJson('/owner/api/dashboard')->assertUnauthorized();
    }

    public function test_kasir_dan_pelanggan_tidak_boleh_membuka_dashboard_owner(): void
    {
        $this->actingAs($this->kasir)
            ->getJson('/owner/api/dashboard')
            ->assertForbidden();
        $this->actingAs($this->kasir)
            ->get('/owner/dashboard')
            ->assertRedirect(route('home'));

        $this->actingAs($this->pelanggan)
            ->getJson('/owner/api/dashboard')
            ->assertForbidden();
        $this->actingAs($this->pelanggan)
            ->get('/owner/dashboard')
            ->assertRedirect(route('home'));
    }

    public function test_owner_membuka_halaman_dashboard(): void
    {
        $response = $this->actingAs($this->owner)->get('/owner/dashboard');

        $response->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('Omzet')
            ->assertSee('Pengeluaran')
            ->assertSee('Laba Bersih')
            ->assertSee('Transaksi')
            ->assertSee('Kondisi Stok')
            ->assertSee('Omzet vs Pengeluaran')
            ->assertSee('cardOmzet')
            ->assertSee('cardPengeluaran')
            ->assertSee('cardLaba')
            ->assertSee('cardMargin')
            ->assertSee('cardTransaksi')
            ->assertSee('grafikBars')
            ->assertSee('tabelStok')
            ->assertSee('data-period="hari"', false)
            ->assertSee('data-period="minggu"', false)
            ->assertSee('data-period="bulan"', false);
    }

    public function test_owner_mendapat_struktur_json_lengkap(): void
    {
        $data = $this->ringkasan();

        foreach ([
            'periode', 'omzet', 'omzet_kasir', 'omzet_online', 'pengeluaran',
            'laba', 'margin', 'transaksi', 'stok', 'grafik',
        ] as $kunci) {
            $this->assertArrayHasKey($kunci, $data, "Kunci {$kunci} tidak ada.");
        }

        $this->assertArrayHasKey('total', $data['transaksi']);
        $this->assertArrayHasKey('kasir', $data['transaksi']);
        $this->assertArrayHasKey('online', $data['transaksi']);
        $this->assertArrayHasKey('ringkasan', $data['stok']);
        $this->assertArrayHasKey('produk', $data['stok']);
        $this->assertArrayHasKey('varian', $data['stok']);
        $this->assertArrayHasKey('label', $data['grafik']);
        $this->assertArrayHasKey('omzet', $data['grafik']);
        $this->assertArrayHasKey('pengeluaran', $data['grafik']);
    }

    // ---------- Filter periode ----------

    public function test_tanpa_parameter_periode_memakai_bulan_berjalan(): void
    {
        $data = $this->ringkasan();

        $this->assertSame('bulan', $data['periode']);
    }

    public function test_filter_hari_hanya_menghitung_transaksi_hari_ini(): void
    {
        $this->transaksiKasir(100000, '2026-03-15 09:00:00');
        $this->transaksiKasir(50000, '2026-03-14 23:59:59');
        $this->pesananOnline(30000, '2026-03-15 08:00:00');
        $this->pesananOnline(20000, '2026-03-14 20:00:00');
        $this->pengeluaran(10000, '2026-03-15');
        $this->pengeluaran(5000, '2026-03-14');

        $data = $this->ringkasan('periode=hari');

        $this->assertEquals(130000, $data['omzet']);
        $this->assertEquals(100000, $data['omzet_kasir']);
        $this->assertEquals(30000, $data['omzet_online']);
        $this->assertEquals(10000, $data['pengeluaran']);
        $this->assertEquals(120000, $data['laba']);
        $this->assertSame(2, $data['transaksi']['total']);
        $this->assertSame(1, $data['transaksi']['kasir']);
        $this->assertSame(1, $data['transaksi']['online']);
    }

    public function test_filter_minggu_mulai_senin_sampai_minggu(): void
    {
        // 15 Maret 2026 hari Minggu; minggu berjalan 9-15 Maret.
        $this->transaksiKasir(10000, '2026-03-09 00:00:00');
        $this->transaksiKasir(20000, '2026-03-15 23:59:59');
        $this->transaksiKasir(100000, '2026-03-08 23:59:59');
        $this->transaksiKasir(200000, '2026-03-16 00:00:00');
        $this->pesananOnline(30000, '2026-03-10 10:00:00');
        $this->pesananOnline(40000, '2026-03-16 10:00:00');

        $data = $this->ringkasan('periode=minggu');

        $this->assertEquals(60000, $data['omzet']);
        $this->assertSame(3, $data['transaksi']['total']);
    }

    public function test_filter_bulan_mencakup_seluruh_bulan_maret(): void
    {
        $this->transaksiKasir(100000, '2026-02-28 23:59:59');
        $this->transaksiKasir(10000, '2026-03-01 00:00:00');
        $this->transaksiKasir(20000, '2026-03-31 23:59:59');
        $this->transaksiKasir(300000, '2026-04-01 00:00:00');

        $data = $this->ringkasan('periode=bulan');

        $this->assertEquals(30000, $data['omzet']);
        $this->assertSame(2, $data['transaksi']['total']);
    }

    public function test_periode_tidak_dikenal_dianggap_bulan(): void
    {
        $this->transaksiKasir(10000, '2026-03-02 09:00:00');

        $data = $this->ringkasan('periode=triwulan');

        $this->assertSame('triwulan', $data['periode']);
        $this->assertEquals(10000, $data['omzet']);
    }

    // ---------- Omzet & transaksi ----------

    public function test_pos_lunas_dihitung_dan_pos_batal_tidak(): void
    {
        $this->transaksiKasir(100000, '2026-03-05 09:00:00');
        $this->transaksiKasir(900000, '2026-03-05 10:00:00', 'cancelled');

        $data = $this->ringkasan();

        $this->assertEquals(100000, $data['omzet']);
        $this->assertSame(1, $data['transaksi']['kasir']);
    }

    public function test_pesanan_online_berbayar_non_batal_dihitung(): void
    {
        $this->pesananOnline(50000, '2026-03-05 09:00:00', 'completed', true);
        $this->pesananOnline(30000, '2026-03-06 09:00:00', 'processing', true);
        $this->pesananOnline(70000, '2026-03-07 09:00:00', 'unpaid', false);
        $this->pesananOnline(80000, '2026-03-08 09:00:00', 'cancelled', true);

        $data = $this->ringkasan();

        $this->assertEquals(80000, $data['omzet']);
        $this->assertSame(2, $data['transaksi']['online']);
    }

    public function test_omzet_memecah_kasir_dan_online(): void
    {
        $this->transaksiKasir(100000, '2026-03-05 09:00:00');
        $this->pesananOnline(50000, '2026-03-05 10:00:00');

        $data = $this->ringkasan();

        $this->assertEquals(150000, $data['omzet']);
        $this->assertEquals(100000, $data['omzet_kasir']);
        $this->assertEquals(50000, $data['omzet_online']);
    }

    public function test_omzet_pesanan_memakai_grand_total_termasuk_ongkir(): void
    {
        $this->pesananOnline(50000, '2026-03-05 09:00:00', 'completed', true, 10000);

        $data = $this->ringkasan();

        $this->assertEquals(60000, $data['omzet']);
    }

    public function test_pesanan_dihitung_berdasarkan_created_at_bukan_paid_at(): void
    {
        // Dibuat 28 Februari, dibayar 1 Maret: tetap masuk Februari.
        $this->pesananOnline(40000, '2026-02-28 20:00:00', 'completed', true);

        Carbon::setTestNow(Carbon::create(2026, 2, 28, 21, 0, 0));
        $februari = $this->ringkasan();

        Carbon::setTestNow(Carbon::create(2026, 3, 15, 10, 0, 0));
        $maret = $this->ringkasan();

        $this->assertEquals(40000, $februari['omzet']);
        $this->assertEquals(0, $maret['omzet']);
    }

    public function test_transaksi_menghitung_total_kasir_dan_online(): void
    {
        $this->transaksiKasir(10000, '2026-03-02 09:00:00');
        $this->transaksiKasir(20000, '2026-03-03 09:00:00');
        $this->transaksiKasir(30000, '2026-03-04 09:00:00', 'cancelled');
        $this->pesananOnline(40000, '2026-03-05 09:00:00');

        $data = $this->ringkasan();

        $this->assertSame(3, $data['transaksi']['total']);
        $this->assertSame(2, $data['transaksi']['kasir']);
        $this->assertSame(1, $data['transaksi']['online']);
    }

    // ---------- Pengeluaran, laba, margin ----------

    public function test_pengeluaran_hanya_dalam_periode_berdasarkan_expense_date(): void
    {
        $this->pengeluaran(10000, '2026-03-01');
        $this->pengeluaran(20000, '2026-02-28');
        $this->pengeluaran(30000, '2026-04-01');

        $data = $this->ringkasan();

        $this->assertEquals(10000, $data['pengeluaran']);
    }

    public function test_semua_kategori_pengeluaran_masuk_total(): void
    {
        foreach ([
            'raw_material' => 10000,
            'packaging' => 20000,
            'operational' => 30000,
            'salary' => 40000,
            'bonus' => 50000,
            'overtime' => 60000,
            'other' => 70000,
        ] as $kategori => $nominal) {
            $this->pengeluaran($nominal, '2026-03-10', $kategori);
        }

        $data = $this->ringkasan();

        $this->assertEquals(280000, $data['pengeluaran']);
    }

    public function test_laba_adalah_omzet_dikurangi_pengeluaran(): void
    {
        $this->transaksiKasir(300000, '2026-03-05 09:00:00');
        $this->pesananOnline(200000, '2026-03-06 09:00:00');
        $this->pengeluaran(125000, '2026-03-07');

        $data = $this->ringkasan();

        $this->assertEquals(500000, $data['omzet']);
        $this->assertEquals(125000, $data['pengeluaran']);
        $this->assertEquals(375000, $data['laba']);
    }

    public function test_margin_dihitung_satu_desimal(): void
    {
        $this->transaksiKasir(300000, '2026-03-05 09:00:00');
        $this->pengeluaran(100000, '2026-03-06');

        $data = $this->ringkasan();

        $this->assertEquals(200000, $data['laba']);
        $this->assertEquals(66.7, $data['margin']);
    }

    public function test_margin_nol_saat_omzet_nol(): void
    {
        $this->pengeluaran(50000, '2026-03-06');

        $data = $this->ringkasan();

        $this->assertEquals(0, $data['omzet']);
        $this->assertEquals(-50000, $data['laba']);
        $this->assertEquals(0, $data['margin']);
    }

    public function test_laba_negatif_dan_margin_negatif(): void
    {
        $this->transaksiKasir(100000, '2026-03-05 09:00:00');
        $this->pengeluaran(250000, '2026-03-06');

        $data = $this->ringkasan();

        $this->assertEquals(-150000, $data['laba']);
        $this->assertEquals(-150.0, $data['margin']);
    }

    public function test_tanpa_transaksi_dan_pengeluaran_semua_nol(): void
    {
        $data = $this->ringkasan();

        $this->assertEquals(0, $data['omzet']);
        $this->assertEquals(0, $data['omzet_kasir']);
        $this->assertEquals(0, $data['omzet_online']);
        $this->assertEquals(0, $data['pengeluaran']);
        $this->assertEquals(0, $data['laba']);
        $this->assertEquals(0, $data['margin']);
        $this->assertSame(0, $data['transaksi']['total']);
        $this->assertSame(0, $data['transaksi']['kasir']);
        $this->assertSame(0, $data['transaksi']['online']);
    }

    // ---------- Grafik ----------

    public function test_grafik_memiliki_lima_kelompok_minggu_dan_label_maret(): void
    {
        $data = $this->ringkasan();

        $this->assertCount(5, $data['grafik']['label']);
        $this->assertSame(
            ['1-7 Mar', '8-14 Mar', '15-21 Mar', '22-28 Mar', '29-31 Mar'],
            $data['grafik']['label']
        );
    }

    public function test_grafik_omzet_dan_pengeluaran_per_minggu_sesuai_hitungan(): void
    {
        $this->transaksiKasir(10000, '2026-03-02 09:00:00');
        $this->transaksiKasir(20000, '2026-03-10 09:00:00');
        $this->transaksiKasir(30000, '2026-03-20 09:00:00');
        $this->transaksiKasir(40000, '2026-03-25 09:00:00');
        $this->transaksiKasir(50000, '2026-03-30 09:00:00');
        $this->pesananOnline(5000, '2026-03-03 09:00:00');
        $this->pesananOnline(15000, '2026-03-11 09:00:00');
        $this->pesananOnline(25000, '2026-03-21 09:00:00');
        $this->pesananOnline(35000, '2026-03-26 09:00:00');
        $this->pesananOnline(45000, '2026-03-31 09:00:00');
        $this->pengeluaran(1000, '2026-03-05');
        $this->pengeluaran(2000, '2026-03-12');
        $this->pengeluaran(3000, '2026-03-20');
        $this->pengeluaran(4000, '2026-03-27');
        $this->pengeluaran(5000, '2026-03-31');

        $data = $this->ringkasan();

        $this->assertEquals([15000, 35000, 55000, 75000, 95000], $data['grafik']['omzet']);
        $this->assertEquals([1000, 2000, 3000, 4000, 5000], $data['grafik']['pengeluaran']);
        $this->assertEquals(275000, array_sum($data['grafik']['omzet']));
        $this->assertEquals($data['omzet'], array_sum($data['grafik']['omzet']));
    }

    public function test_grafik_tetap_bulan_berjalan_saat_filter_hari_atau_minggu(): void
    {
        $this->transaksiKasir(10000, '2026-03-02 09:00:00');
        $this->transaksiKasir(20000, '2026-03-15 09:00:00');

        $harian = $this->ringkasan('periode=hari');
        $mingguan = $this->ringkasan('periode=minggu');

        $this->assertEquals(20000, $harian['omzet']);
        $this->assertEquals(30000, array_sum($harian['grafik']['omzet']));
        $this->assertEquals(20000, $mingguan['omzet']);
        $this->assertCount(5, $harian['grafik']['label']);
    }

    public function test_grafik_bulan_februari_memakai_label_29_28(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 2, 15, 10, 0, 0));
        $this->transaksiKasir(10000, '2026-02-28 09:00:00');

        $data = $this->ringkasan();

        $this->assertSame('29-28 Feb', $data['grafik']['label'][4]);
        $this->assertEquals(0, $data['grafik']['omzet'][4]);
        $this->assertEquals(10000, array_sum($data['grafik']['omzet']));
    }

    public function test_grafik_bulan_30_hari_berakhir_di_tanggal_30(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 4, 15, 10, 0, 0));

        $data = $this->ringkasan();

        $this->assertSame('29-30 Apr', $data['grafik']['label'][4]);
    }

    public function test_label_grafik_memakai_nama_bulan_bahasa_inggris(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 10, 15, 10, 0, 0));

        $data = $this->ringkasan();

        $this->assertSame('1-7 Oct', $data['grafik']['label'][0]);
    }

    // ---------- Stok ----------

    public function test_dashboard_menyertakan_ringkasan_produk_dan_varian_stok(): void
    {
        $data = $this->ringkasan();

        $this->assertSame(11, $data['stok']['ringkasan']['total']);
        $this->assertSame(9, $data['stok']['ringkasan']['aman']);
        $this->assertSame(1, $data['stok']['ringkasan']['menipis']);
        $this->assertSame(1, $data['stok']['ringkasan']['habis']);
        $this->assertCount(3, $data['stok']['produk']);
        $this->assertCount(8, $data['stok']['varian']);

        $large = collect($data['stok']['produk'])->firstWhere('size', 'Large');
        $this->assertSame('menipis', $large['status']);
        $this->assertSame(3, $large['stock']);
        $this->assertSame(5, $large['min_stock']);
    }

    public function test_stok_dashboard_sama_dengan_endpoint_ketersediaan(): void
    {
        $dashboard = $this->ringkasan();
        $ketersediaan = $this->actingAs($this->owner)
            ->getJson('/owner/api/produk/ketersediaan')
            ->assertOk()
            ->json('data');

        $this->assertEquals($ketersediaan, $dashboard['stok']);
    }

    public function test_produk_nonaktif_dianggap_habis_di_dashboard(): void
    {
        $produk = $this->data['produk'];
        $produk->update(['is_active' => false]);

        $data = $this->ringkasan();
        $status = collect($data['stok']['produk'])
            ->where('product', 'Chikumi Original Box')
            ->pluck('status')
            ->all();

        $this->assertSame(['habis', 'habis'], $status);
    }

    // ---------- Konsistensi antar halaman ----------

    public function test_ringkasan_dashboard_sama_dengan_laporan_laba_rugi(): void
    {
        $this->transaksiKasir(100000, '2026-03-05 09:00:00');
        $this->pesananOnline(50000, '2026-03-06 09:00:00');
        $this->pengeluaran(20000, '2026-03-07', 'packaging');

        $dashboard = $this->ringkasan();
        $laporan = $this->actingAs($this->owner)
            ->getJson('/owner/api/laporan/laba-rugi?periode=2026-03')
            ->assertOk()
            ->json('data');

        $this->assertEquals($laporan['omzet'], $dashboard['omzet']);
        $this->assertEquals($laporan['total_pengeluaran'], $dashboard['pengeluaran']);
        $this->assertEquals($laporan['laba_bersih'], $dashboard['laba']);
        $this->assertEquals($laporan['transaksi'], $dashboard['transaksi']['total']);
    }

    public function test_omzet_dashboard_sama_dengan_rekap_pendapatan_bulan_berjalan(): void
    {
        $this->transaksiKasir(100000, '2026-03-05 09:00:00');
        $this->pesananOnline(50000, '2026-03-06 09:00:00');
        $this->pengeluaran(20000, '2026-03-07');

        $dashboard = $this->ringkasan();
        $rekap = $this->actingAs($this->owner)
            ->getJson('/owner/api/laporan/pendapatan?rekap=harian&periode=2026-03')
            ->assertOk()
            ->json('data.total');

        $this->assertEquals($rekap['omzet'], $dashboard['omzet']);
        $this->assertEquals($rekap['pengeluaran'], $dashboard['pengeluaran']);
        $this->assertEquals($rekap['laba'], $dashboard['laba']);
        $this->assertEquals($rekap['transaksi'], $dashboard['transaksi']['total']);
    }

    public function test_pratinjau_frontend_tanpa_login_mengembalikan_data_dashboard(): void
    {
        $this->transaksiKasir(75000, '2026-03-05 09:00:00');

        $response = $this->getJson('/frontend/owner/api/dashboard?periode=bulan');

        $response->assertOk();
        $this->assertEquals(75000, $response->json('data.omzet'));
        $this->get('/frontend/owner/dashboard')
            ->assertOk()
            ->assertSee('API_BASE', false);
    }

    public function test_nilai_desimal_pengeluaran_tidak_hilang(): void
    {
        $this->transaksiKasir(100000, '2026-03-05 09:00:00');
        $this->pengeluaran(1500.75, '2026-03-06', 'other');

        $data = $this->ringkasan();

        $this->assertEquals(1500.75, $data['pengeluaran']);
        $this->assertEquals(98499.25, $data['laba']);
    }
}
