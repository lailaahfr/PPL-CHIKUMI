<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Customer\AddressController;
use App\Http\Controllers\Customer\CartController;
use App\Http\Controllers\Customer\CatalogController;
use App\Http\Controllers\Customer\DashboardController;
use App\Http\Controllers\Customer\DeliveryMethodController;
use App\Http\Controllers\Customer\OrderController;
use App\Http\Controllers\Customer\PaymentController;
use App\Http\Controllers\Customer\ProductController as CustomerProductController;
use App\Http\Controllers\Customer\ShippingCostController;
use App\Http\Controllers\Kasir\DashboardController as KasirDashboardController;
use App\Http\Controllers\Kasir\HistoryController as KasirHistoryController;
use App\Http\Controllers\Kasir\OnlineOrderController as KasirOnlineOrderController;
use App\Http\Controllers\Kasir\TransactionController as KasirTransactionController;
use App\Http\Controllers\Owner\DashboardController as OwnerDashboardController;
use App\Http\Controllers\Owner\ExpenseController;
use App\Http\Controllers\Owner\LedgerController;
use App\Http\Controllers\Owner\ProductController;
use App\Http\Controllers\Owner\ProductSizeController;
use App\Http\Controllers\Owner\ReportController;
use App\Http\Controllers\Owner\ShippingConfirmationController;
use App\Http\Controllers\Owner\VariantController;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// LANDING SETELAH LOGIN / REGISTER (dipisah per hak akses role)
Route::get('/', function () {
    if (! Auth::check()) {
        return redirect()->route('customer.dashboard');
    }

    return match (Auth::user()->role) {
        'owner' => redirect()->route('owner.dashboard'),
        'cashier' => redirect()->route('kasir.dashboard'),
        default => redirect()->route('customer.dashboard'),
    };
})->name('home');

// HALAMAN & PROSES AUTH (cuma bisa diakses tamu)
Route::middleware('guest')->group(function () {
    Route::get('/login', function (Request $request) {
        $kembali = $request->query('kembali');
        if (is_string($kembali) && str_starts_with($kembali, '/') && ! str_starts_with($kembali, '//')) {
            $request->session()->put('url.intended', url($kembali));
        }

        return view('auth.login');
    })->name('login');

    Route::post('/login', LoginController::class)->name('login.store');

    Route::get('/register', function () {
        return view('auth.register');
    })->name('register');

    Route::post('/register', RegisterController::class)->name('register.store');
});

// KELUAR
Route::post('/logout', LogoutController::class)->middleware('auth')->name('logout');

// BERANDA PELANGGAN (bisa dilihat tanpa login)
Route::get('/customer/dashboard', [DashboardController::class, 'page'])
    ->name('customer.dashboard');

// HALAMAN PRODUK (bisa dilihat tanpa login; tambah ke keranjang tetap wajib login)
Route::get('/customer/produk', function (Request $request) {
    // Owner/kasir yang sudah login diarahkan ke dashboard masing-masing.
    if ($request->user() && $request->user()->role !== 'customer') {
        return redirect()->route('home');
    }

    $produk = Product::with(['sizes', 'variants'])
        ->where('is_active', true)
        ->when($request->integer('produk'), fn ($query, $id) => $query->whereKey($id))
        ->orderBy('id')
        ->first();

    return view('customer.produk', ['produk' => $produk]);
})->name('customer.produk');

// AREA DENGAN HAK AKSES (placeholder berisi tombol logout sementara)
Route::middleware('auth')->group(function () {
    Route::get('/owner/dashboard', [OwnerDashboardController::class, 'page'])
        ->middleware('role:owner')->name('owner.dashboard');

    Route::get('/kasir/dashboard', [KasirDashboardController::class, 'page'])
        ->middleware('role:owner,cashier')->name('kasir.dashboard');
    Route::post('/kasir/api/transaksi', [KasirTransactionController::class, 'store'])
        ->middleware('role:owner,cashier')->name('kasir.transaksi.store');

    Route::get('/kasir/riwayat', function () {
        return view('kasir.riwayat');
    })->middleware('role:owner,cashier')->name('kasir.riwayat');
    Route::get('/kasir/api/riwayat', [KasirHistoryController::class, 'index'])
        ->middleware('role:owner,cashier')->name('kasir.riwayat.api');
    Route::get('/kasir/api/pesanan-online', [KasirOnlineOrderController::class, 'index'])
        ->middleware('role:owner,cashier')->name('kasir.pesanan-online.api');
    Route::patch('/kasir/api/pesanan-online/{pesanan}/siap', [KasirOnlineOrderController::class, 'ready'])
        ->whereNumber('pesanan')->middleware('role:owner,cashier')->name('kasir.pesanan-online.siap');
    Route::patch('/kasir/api/pesanan-online/{pesanan}/selesai', [KasirOnlineOrderController::class, 'complete'])
        ->whereNumber('pesanan')->middleware('role:owner,cashier')->name('kasir.pesanan-online.selesai');
    Route::get('/customer/api/katalog', [CatalogController::class, 'index'])->name('customer.katalog');

    Route::get('/customer/keranjang', function () {
        return view('customer.keranjang');
    })->middleware('role:customer')->name('customer.keranjang');

    Route::get('/customer/checkout', function () {
        return view('customer.checkout');
    })->middleware('role:customer')->name('customer.checkout');

    Route::get('/customer/alamat', function () {
        return view('customer.alamat');
    })->middleware('role:customer')->name('customer.alamat');

    Route::get('/customer/pembayaran', function () {
        return view('customer.pembayaran');
    })->middleware('role:customer')->name('customer.pembayaran');

    Route::get('/kasir/pesanan-online', function () {
        return view('kasir.pesanan-online');
    })->middleware('role:owner,cashier')->name('kasir.pesanan-online');

    Route::get('/customer/pesanan', function () {
        return view('customer.pesanan');
    })->middleware('role:customer')->name('customer.pesanan');

    Route::get('/customer/pesanan/detail', function () {
        return view('customer.pesanan-detail');
    })->middleware('role:customer')->name('customer.pesanan.detail');

    // Tanpa nama route: view lama memanggil route('customer.produk', ['ukuran'=>...])
    // yang tidak cocok parameternya -> UrlGenerationException loop. Saat wiring API,
    // pakai /customer/api/produk/{id_produk} langsung (lihat docs/API-KATALOG.md).
    Route::get('/customer/api/produk/{produk}', [CustomerProductController::class, 'show'])->whereNumber('produk');
    Route::get('/customer/api/produk/{produk}/harga', [CustomerProductController::class, 'price'])->whereNumber('produk');
    Route::prefix('customer/api')->middleware('role:customer')->group(function () {
        Route::get('keranjang', [CartController::class, 'index'])->name('customer.keranjang.index');
        Route::post('keranjang', [CartController::class, 'store'])->name('customer.keranjang.store');
        Route::put('keranjang/{keranjang}', [CartController::class, 'update'])->whereNumber('keranjang')->name('customer.keranjang.update');
        Route::delete('keranjang/{keranjang}', [CartController::class, 'destroy'])->whereNumber('keranjang')->name('customer.keranjang.destroy');
        Route::get('metode-penerimaan', [DeliveryMethodController::class, 'index'])->name('customer.metode-penerimaan');
        Route::get('ongkir', [ShippingCostController::class, 'quote'])->name('customer.ongkir');
        Route::get('kota', [ShippingCostController::class, 'cities'])->name('customer.kota');
        Route::get('pesanan', [OrderController::class, 'index'])->name('customer.pesanan.index');
        Route::post('pesanan/checkout', [OrderController::class, 'checkout'])->name('customer.pesanan.checkout');
        Route::get('pesanan/{pesanan}', [OrderController::class, 'show'])->whereNumber('pesanan')->name('customer.pesanan.show');
        Route::patch('pesanan/{pesanan}/batal', [OrderController::class, 'cancel'])->whereNumber('pesanan')->name('customer.pesanan.batal');
        Route::get('pesanan/{pesanan}/pembayaran', [PaymentController::class, 'show'])->whereNumber('pesanan')->name('customer.pesanan.pembayaran');
        Route::post('pesanan/{pesanan}/bayar', [PaymentController::class, 'charge'])->whereNumber('pesanan')->name('customer.pesanan.bayar');
        Route::get('pesanan/{pesanan}/status-pembayaran', [PaymentController::class, 'status'])->whereNumber('pesanan')->name('customer.pesanan.status-pembayaran');
        Route::get('pesanan/{pesanan}/qr', [PaymentController::class, 'qr'])->whereNumber('pesanan')->name('customer.pesanan.qr');
        Route::get('alamat', [AddressController::class, 'index'])->name('customer.alamat.index');
        Route::post('alamat', [AddressController::class, 'store'])->name('customer.alamat.store');
        Route::put('alamat/{alamat}', [AddressController::class, 'update'])->whereNumber('alamat')->name('customer.alamat.update');
        Route::delete('alamat/{alamat}', [AddressController::class, 'destroy'])->whereNumber('alamat')->name('customer.alamat.destroy');
    });

    Route::get('/owner/produk/{produk}/edit/{ukuran?}', [ProductController::class, 'pageEdit'])
        ->whereNumber('produk')->whereNumber('ukuran')->middleware('role:owner')->name('owner.produk.edit');

    Route::get('/owner/produk', [ProductController::class, 'pageIndex'])
        ->middleware('role:owner')->name('owner.produk');

    Route::get('/owner/stok', [ProductController::class, 'pageStok'])
        ->middleware('role:owner')->name('owner.stok');

    Route::get('/owner/transaksi', function () {
        return view('owner.transaksi');
    })->middleware('role:owner')->name('owner.transaksi');

    Route::get('/owner/laporan', function () {
        return view('owner.laporan');
    })->middleware('role:owner')->name('owner.laporan');

    Route::get('/owner/laporan/cetak', [ReportController::class, 'cetak'])
        ->middleware('role:owner')->name('owner.laporan.cetak');

    Route::prefix('owner/api')->middleware('role:owner')->group(function () {
        Route::get('dashboard', [OwnerDashboardController::class, 'summary'])->name('owner.dashboard.api');

        Route::get('laporan/pendapatan', [ReportController::class, 'pendapatan'])->name('owner.laporan.pendapatan');
        Route::get('laporan/laba-rugi', [ReportController::class, 'labaRugi'])->name('owner.laporan.laba-rugi');
        Route::get('laporan/export', [ReportController::class, 'exportPendapatan'])->name('owner.laporan.export');
        Route::get('transaksi', [LedgerController::class, 'index'])->name('owner.transaksi.api');
        Route::get('transaksi/export', [LedgerController::class, 'export'])->name('owner.transaksi.export');

        Route::get('pengeluaran', [ExpenseController::class, 'index'])->name('owner.pengeluaran.index');
        Route::get('pengeluaran/kategori', [ExpenseController::class, 'categories'])->name('owner.pengeluaran.kategori');
        Route::post('pengeluaran', [ExpenseController::class, 'store'])->name('owner.pengeluaran.store');
        Route::put('pengeluaran/{pengeluaran}', [ExpenseController::class, 'update'])->whereNumber('pengeluaran')->name('owner.pengeluaran.update');
        Route::delete('pengeluaran/{pengeluaran}', [ExpenseController::class, 'destroy'])->whereNumber('pengeluaran')->name('owner.pengeluaran.destroy');

        Route::get('produk', [ProductController::class, 'index'])->name('owner.produk.index');
        Route::post('produk', [ProductController::class, 'store'])->name('owner.produk.store');
        Route::get('produk/ketersediaan', [ProductController::class, 'availability'])->name('owner.produk.ketersediaan');

        Route::get('produk/{produk}', [ProductController::class, 'show'])->whereNumber('produk')->name('owner.produk.show');
        Route::put('produk/{produk}', [ProductController::class, 'update'])->whereNumber('produk')->name('owner.produk.update');
        Route::delete('produk/{produk}', [ProductController::class, 'destroy'])->whereNumber('produk')->name('owner.produk.destroy');

        Route::post('produk/{produk}/ukuran', [ProductSizeController::class, 'store'])->whereNumber('produk')->name('owner.ukuran.store');
        Route::put('ukuran/{ukuran}', [ProductSizeController::class, 'update'])->whereNumber('ukuran')->name('owner.ukuran.update');
        Route::patch('ukuran/{ukuran}/stok', [ProductSizeController::class, 'updateStok'])->whereNumber('ukuran')->name('owner.ukuran.stok');
        Route::patch('ukuran/{ukuran}/minimum', [ProductSizeController::class, 'updateMinimum'])->whereNumber('ukuran')->name('owner.ukuran.minimum');
        Route::delete('ukuran/{ukuran}', [ProductSizeController::class, 'destroy'])->whereNumber('ukuran')->name('owner.ukuran.destroy');

        Route::post('produk/{produk}/varian', [VariantController::class, 'store'])->whereNumber('produk')->name('owner.varian.store');
        Route::put('varian/{varian}', [VariantController::class, 'update'])->whereNumber('varian')->name('owner.varian.update');
        Route::patch('varian/{varian}/status', [VariantController::class, 'updateStatus'])->whereNumber('varian')->name('owner.varian.status');
        Route::delete('varian/{varian}', [VariantController::class, 'destroy'])->whereNumber('varian')->name('owner.varian.destroy');
        Route::get('titik-asal', [ShippingConfirmationController::class, 'origins'])->name('owner.titik-asal.index');
        Route::post('titik-asal', [ShippingConfirmationController::class, 'storeOrigin'])->name('owner.titik-asal.store');
        Route::put('titik-asal/{origin}', [ShippingConfirmationController::class, 'updateOrigin'])->whereNumber('origin')->name('owner.titik-asal.update');
        Route::get('kurir', [ShippingConfirmationController::class, 'couriers'])->name('owner.kurir.index');
        Route::post('kurir', [ShippingConfirmationController::class, 'storeCourier'])->name('owner.kurir.store');
        Route::put('kurir/{courier}', [ShippingConfirmationController::class, 'updateCourier'])->whereNumber('courier')->name('owner.kurir.update');
        Route::get('pesanan', [ShippingConfirmationController::class, 'orders'])->name('owner.pesanan.index');
        Route::patch('pesanan/{pesanan}/konfirmasi-pengiriman', [ShippingConfirmationController::class, 'confirm'])
            ->whereNumber('pesanan')->name('owner.pesanan.konfirmasi-pengiriman');
    });
});

// FRONTEND DEVELOPMENT (hanya aktif di laptop: APP_ENV=local).
// Di hosting (APP_ENV=production) semua route /frontend/* mati -> 404.
if (app()->environment('local')) {
    Route::get('/frontend/owner/dashboard', [OwnerDashboardController::class, 'page'])
        ->name('frontend.owner');
    Route::get('/frontend/owner/api/dashboard', [OwnerDashboardController::class, 'summary']);
    Route::get('/frontend/owner/api/ketersediaan', [ProductController::class, 'availability']);
    Route::get('/frontend/owner/api/laporan/pendapatan', [ReportController::class, 'pendapatan']);
    Route::get('/frontend/owner/api/laporan/laba-rugi', [ReportController::class, 'labaRugi']);
    Route::get('/frontend/owner/api/transaksi', [LedgerController::class, 'index']);
    Route::get('/frontend/owner/api/pengeluaran', [ExpenseController::class, 'index']);
    Route::get('/frontend/owner/api/pengeluaran/kategori', [ExpenseController::class, 'categories']);
    Route::get('/frontend/customer/dashboard', [DashboardController::class, 'page'])
        ->name('frontend.customer.dashboard');
    Route::get('/frontend/customer/api/katalog', [CatalogController::class, 'index'])
        ->name('frontend.customer.katalog');
    Route::get('/frontend/customer/produk', function (Request $request) {
        $produk = Product::with(['sizes', 'variants'])
            ->where('is_active', true)
            ->when($request->integer('produk'), fn ($query, $id) => $query->whereKey($id))
            ->orderBy('id')
            ->first();
        return view('customer.produk', ['produk' => $produk]);
    })->name('frontend.customer.produk');
    Route::get('/frontend/customer/keranjang', function () {
        return view('customer.keranjang');
    })->name('frontend.customer.keranjang');

    Route::get('/frontend/kasir/dashboard', [KasirDashboardController::class, 'page'])
        ->name('frontend.kasir.dashboard');

    Route::get('/frontend/kasir/riwayat', function () {
        return view('kasir.riwayat');
    })->name('frontend.kasir.riwayat');
    Route::get('/frontend/kasir/api/riwayat', [KasirHistoryController::class, 'index']);
    Route::get('/frontend/kasir/api/pesanan-online', [KasirOnlineOrderController::class, 'index']);
    Route::patch('/frontend/kasir/api/pesanan-online/{pesanan}/siap', [KasirOnlineOrderController::class, 'ready'])->whereNumber('pesanan');
    Route::patch('/frontend/kasir/api/pesanan-online/{pesanan}/selesai', [KasirOnlineOrderController::class, 'complete'])->whereNumber('pesanan');

    Route::get('/frontend/customer/checkout', function () {
        return view('customer.checkout');
    })->name('frontend.customer.checkout');

    Route::get('/frontend/customer/alamat', function () {
        return view('customer.alamat');
    })->name('frontend.customer.alamat');

    Route::get('/frontend/customer/pembayaran', function () {
        return view('customer.pembayaran');
    })->name('frontend.customer.pembayaran');

    Route::get('/frontend/kasir/pesanan-online', function () {
        return view('kasir.pesanan-online');
    })->name('frontend.kasir.pesanan-online');

    Route::get('/frontend/customer/pesanan', function () {
        return view('customer.pesanan');
    })->name('frontend.customer.pesanan');

    Route::get('/frontend/customer/pesanan/detail', function () {
        return view('customer.pesanan-detail');
    })->name('frontend.customer.pesanan.detail');

    Route::get('/frontend/owner/transaksi', function () {
        return view('owner.transaksi');
    })->name('frontend.owner.transaksi');

    Route::get('/frontend/owner/laporan', function () {
        return view('owner.laporan');
    })->name('frontend.owner.laporan');
    Route::get('/frontend/owner/laporan/cetak', [ReportController::class, 'cetak'])->name('frontend.owner.laporan.cetak');
    Route::get('/frontend/owner/api/laporan/export', [ReportController::class, 'exportPendapatan']);
    Route::get('/frontend/owner/api/transaksi/export', [LedgerController::class, 'export']);

    // API dev kasir (tanpa login; kirim header `X-Dev-Kasir: <id kasir/owner>`)
    Route::post('/frontend/kasir/api/transaksi', [KasirTransactionController::class, 'store']);

    // API dev pelanggan (tanpa login; kirim header `X-Dev-Customer: <id pelanggan>` untuk data milik pelanggan tsb)
    Route::prefix('frontend/customer/api')->group(function () {
        Route::get('produk/{produk}', [CustomerProductController::class, 'show'])->whereNumber('produk');
        Route::get('produk/{produk}/harga', [CustomerProductController::class, 'price'])->whereNumber('produk');
        Route::get('keranjang', [CartController::class, 'index']);
        Route::post('keranjang', [CartController::class, 'store']);
        Route::put('keranjang/{keranjang}', [CartController::class, 'update'])->whereNumber('keranjang');
        Route::delete('keranjang/{keranjang}', [CartController::class, 'destroy'])->whereNumber('keranjang');
        Route::get('metode-penerimaan', [DeliveryMethodController::class, 'index']);
        Route::get('ongkir', [ShippingCostController::class, 'quote']);
        Route::get('kota', [ShippingCostController::class, 'cities']);
        Route::get('pesanan', [OrderController::class, 'index']);
        Route::post('pesanan/checkout', [OrderController::class, 'checkout']);
        Route::get('pesanan/{pesanan}', [OrderController::class, 'show'])->whereNumber('pesanan');
        Route::patch('pesanan/{pesanan}/batal', [OrderController::class, 'cancel'])->whereNumber('pesanan');
        Route::get('pesanan/{pesanan}/pembayaran', [PaymentController::class, 'show'])->whereNumber('pesanan');
        Route::post('pesanan/{pesanan}/bayar', [PaymentController::class, 'charge'])->whereNumber('pesanan');
        Route::get('pesanan/{pesanan}/status-pembayaran', [PaymentController::class, 'status'])->whereNumber('pesanan');
        Route::get('pesanan/{pesanan}/qr', [PaymentController::class, 'qr'])->whereNumber('pesanan');
        Route::get('alamat', [AddressController::class, 'index']);
        Route::post('alamat', [AddressController::class, 'store']);
        Route::put('alamat/{alamat}', [AddressController::class, 'update'])->whereNumber('alamat');
        Route::delete('alamat/{alamat}', [AddressController::class, 'destroy'])->whereNumber('alamat');
    });
}

// CALLBACK DUITKU (tanpa login; keaslian dicek lewat signature HMAC)
Route::post('/payment/callback', [PaymentController::class, 'callback'])->name('payment.callback');