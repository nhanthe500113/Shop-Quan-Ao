<?php

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\AdminProductController;
use App\Http\Controllers\AdminCategoryController;
use App\Http\Controllers\ExcelImportController;
use App\Models\Category;
use App\Models\Product;
use App\Models\Wishlist;
use App\Http\Controllers\CartController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\SizeAdviceController;
use App\Http\Controllers\ProductController;
use Illuminate\Http\Request;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\Admin\DashboardController;
use Illuminate\Support\Facades\Http;
use App\Models\Brand;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| 1. Giao diện Xác thực (Auth)
|--------------------------------------------------------------------------
*/
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');;
Route::post('/login', [LoginController::class, 'login']);
Route::post('/logout', [LoginController::class, 'logout']);
Route::get('/register', [LoginController::class, 'showRegisterForm']);
Route::post('/register', [LoginController::class, 'register']);
Route::get('/forgot-password', [LoginController::class, 'showForgotPasswordForm']);
Route::post('/forgot-password', [LoginController::class, 'sendResetLinkEmail']);
Route::get('/auth/google', [LoginController::class, 'redirectToGoogle'])->name('google.login');
Route::get('/auth/google/callback', [LoginController::class, 'handleGoogleCallback']);

/*
|--------------------------------------------------------------------------
| 2. Giao diện Khách hàng (Storefront)
|--------------------------------------------------------------------------
*/
Route::get('/', [HomeController::class, 'index']);

Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart/add', [CartController::class, 'add'])->name('cart.add');
Route::post('/cart/qty', [CartController::class, 'updateQty'])->name('cart.qty');
Route::post('/cart/remove', [CartController::class, 'remove'])->name('cart.remove');
Route::post('/cart/prepare-checkout', [CartController::class, 'prepareCheckout'])->name('cart.prepare-checkout');

// Thanh toán: cần đăng nhập vì đơn hàng gắn với user_id
Route::middleware('auth')->group(function () {
    Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::post('/checkout/coupon', [CheckoutController::class, 'applyCoupon'])->name('checkout.coupon');
    Route::post('/checkout/zalopay/create', [CheckoutController::class, 'createSandboxOrder'])->name('checkout.zalopay.create');
    Route::get('/checkout/zalopay/status/{appTransId}', [CheckoutController::class, 'zalopayStatus'])->name('checkout.zalopay.status');
    Route::get('/checkout/zalopay/callback', [CheckoutController::class, 'zalopayCallback'])->name('checkout.zalopay.callback');
    Route::get('/order-success/{order}', [CheckoutController::class, 'success'])->name('order.success');
});

// Webhook do máy chủ ZaloPay gọi (không có session/đăng nhập) -> KHÔNG đặt trong nhóm auth; đã miễn CSRF ở bootstrap/app.php
Route::post('/checkout/zalopay/webhook', [CheckoutController::class, 'zalopayWebhook'])->name('checkout.zalopay.webhook');

// Tư vấn chọn size theo chiều cao / cân nặng
Route::get('/api/size-advice', [SizeAdviceController::class, 'recommend'])->name('size.advice');

Route::get('/order-success', function () {
    return view('storefront.order-success');
});
// Nhóm chức năng Hồ sơ cá nhân (Yêu cầu đăng nhập)
Route::middleware('auth')->prefix('profile')->group(function () {
    Route::get('/', [ProfileController::class, 'index'])->name('profile');
    Route::post('/update', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::post('/wishlist/toggle/{productId}', [ProfileController::class, 'toggleWishlist'])->name('profile.wishlist.toggle');
    Route::post('/order/cancel/{orderId}', [ProfileController::class, 'cancelOrder'])->name('profile.order.cancel');
    Route::post('/size-advice', [ProfileController::class, 'adviseSize'])->name('profile.size.advice');
});
Route::get('/flash-sale', function () {
    return view('storefront.flash-sale');
});
Route::post('/api/chatbot', [ChatbotController::class, 'handleChat']);

// Nhóm Sản phẩm (Đã trỏ vào thư mục con products)
Route::get('/products', [ProductController::class, 'index'])->name('products.index');
Route::get('/products/{id}', [ProductController::class, 'show'])->name('product.show');

// Nhóm Bộ sưu tập (Đã trỏ vào thư mục con collections)
Route::view('/collections', 'storefront.collections.index');
Route::get('/collections/{slug}', function ($slug) {
    return view('storefront.collections.show'); 
});

/*
|--------------------------------------------------------------------------
| 3. Giao diện Quản trị (Admin Panel)
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('admin.dashboard');
    Route::get('/products', [AdminProductController::class, 'index']);
    Route::post('/products', [AdminProductController::class, 'store']);
    Route::post('/products/import', [ExcelImportController::class, 'import']);
    Route::get('/products/import/sample', [ExcelImportController::class, 'downloadSample']);
    Route::post('/products/{id}', [AdminProductController::class, 'update']);
    Route::delete('/products/{id}', [AdminProductController::class, 'destroy']);
    Route::get('/categories', [AdminCategoryController::class, 'index']);
    Route::post('/categories', [AdminCategoryController::class, 'store']);
    Route::put('/categories/{id}', [AdminCategoryController::class, 'update']);
    Route::delete('/categories/{id}', [AdminCategoryController::class, 'destroy']);
    Route::view('/orders', 'admin.orders');
    Route::view('/promotions', 'admin.promotions');
    Route::view('/customers', 'admin.customers');
    
});

// 1. Trang chủ: Kéo toàn bộ sản phẩm từ DB ra để trưng bày ở cửa hàng
Route::get('/fastbuy', function (Request $request) {

    $query = Product::query()
        ->where('status', 'active');

    if ($request->filled('keyword')) {

        $query->where(
            'name',
            'like',
            '%' . $request->keyword . '%'
        );
    }

    if ($request->filled('categories')) {

        $query->whereHas(
            'category',
            function ($q) use ($request) {

                $q->whereIn(
                    'name',
                    $request->categories
                );
            }
        );
    }

    $products = $query
        ->with('category')
        ->paginate(6)
        ->withQueryString();

    return view(
        'storefront.fastbuy',
        compact('products')
    );
});
