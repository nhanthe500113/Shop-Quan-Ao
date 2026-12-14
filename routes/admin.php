<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\AdminBrandController;
use App\Http\Controllers\AdminCategoryController;
use App\Http\Controllers\AdminCouponController;
use App\Http\Controllers\AdminCustomerController;
use App\Http\Controllers\AdminProductController;
use App\Http\Controllers\AdminPromotionController;
use App\Http\Controllers\AdminSizeChartController;
use App\Http\Controllers\ExcelImportController;
use App\Http\Controllers\OrderController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Khu vực quản trị (/admin)
|--------------------------------------------------------------------------
| Bắt buộc đăng nhập + role = admin (middleware 'auth' và 'admin').
| Nạp file này trong routes/web.php bằng:   require __DIR__ . '/admin.php';
*/
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {

    // Tổng quan
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/api/dashboard/chart', [DashboardController::class, 'getChartData'])->name('dashboard.chart');
    Route::get('/reports/revenue', [DashboardController::class, 'exportReport'])->name('reports.revenue');

    // Sản phẩm
    Route::get('/products', [AdminProductController::class, 'index'])->name('products.index');
    Route::post('/products', [AdminProductController::class, 'store'])->name('products.store');
    Route::post('/products/import', [ExcelImportController::class, 'import'])->name('products.import');
    Route::get('/products/import/sample', [ExcelImportController::class, 'downloadSample'])->name('products.import.sample');
    Route::post('/products/{id}', [AdminProductController::class, 'update'])->whereNumber('id')->name('products.update');
    Route::delete('/products/{id}', [AdminProductController::class, 'destroy'])->whereNumber('id')->name('products.destroy');

    // Danh mục
    Route::get('/categories', [AdminCategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [AdminCategoryController::class, 'store'])->name('categories.store');
    Route::put('/categories/{id}', [AdminCategoryController::class, 'update'])->whereNumber('id')->name('categories.update');
    Route::delete('/categories/{id}', [AdminCategoryController::class, 'destroy'])->whereNumber('id')->name('categories.destroy');

    // Thương hiệu
    Route::get('/brands', [AdminBrandController::class, 'index'])->name('brands.index');
    Route::post('/brands', [AdminBrandController::class, 'store'])->name('brands.store');
    Route::put('/brands/{id}', [AdminBrandController::class, 'update'])->whereNumber('id')->name('brands.update');
    Route::delete('/brands/{id}', [AdminBrandController::class, 'destroy'])->whereNumber('id')->name('brands.destroy');

    // Bảng size (tư vấn chọn size)
    Route::get('/size-charts', [AdminSizeChartController::class, 'index'])->name('size-charts.index');
    Route::put('/size-charts', [AdminSizeChartController::class, 'save'])->name('size-charts.save');
    Route::post('/size-charts/preview', [AdminSizeChartController::class, 'preview'])->name('size-charts.preview');

    // Đơn hàng
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::post('/orders/status', [OrderController::class, 'updateStatus'])->name('orders.updateStatus');
    Route::post('/orders/bulk-status', [OrderController::class, 'bulkUpdate'])->name('orders.bulkUpdate');
    Route::post('/orders/confirm-payment', [OrderController::class, 'confirmPayment'])->name('orders.confirmPayment');

    // Khách hàng (chỉ xem)
    Route::get('/customers', [AdminCustomerController::class, 'index'])->name('customers.index');

    // Khuyến mãi: mã giảm giá + giảm % theo sản phẩm
    Route::get('/promotions', [AdminPromotionController::class, 'index'])->name('promotions.index');
    Route::post('/promotions', [AdminPromotionController::class, 'store'])->name('promotions.store');
    Route::put('/promotions/{id}', [AdminPromotionController::class, 'update'])->whereNumber('id')->name('promotions.update');
    Route::delete('/promotions/{id}', [AdminPromotionController::class, 'destroy'])->whereNumber('id')->name('promotions.destroy');

    Route::post('/coupons', [AdminCouponController::class, 'store'])->name('coupons.store');
    Route::put('/coupons/{id}', [AdminCouponController::class, 'update'])->whereNumber('id')->name('coupons.update');
    Route::delete('/coupons/{id}', [AdminCouponController::class, 'destroy'])->whereNumber('id')->name('coupons.destroy');
});
