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

Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
Route::post('/checkout/zalopay/create', [CheckoutController::class, 'createSandboxOrder'])->name('checkout.zalopay.create');
Route::get('/checkout/zalopay/status/{appTransId}', [CheckoutController::class, 'zalopayStatus'])->name('checkout.zalopay.status');
Route::get('/checkout/zalopay/callback', [CheckoutController::class, 'zalopayCallback'])->name('checkout.zalopay.callback');
Route::post('/checkout/zalopay/webhook', [CheckoutController::class, 'zalopayWebhook'])->name('checkout.zalopay.webhook');
Route::get('/order-success/{order}', [CheckoutController::class, 'success'])->name('order.success');

Route::get('/order-success', function () {
    return view('storefront.order-success');
});
Route::get('/profile', [ProfileController::class, 'index'])->name('profile')->middleware('auth');
Route::post('/profile/update', [ProfileController::class, 'update'])->middleware('auth');
Route::post('/profile/wishlist/toggle/{productId}', [ProfileController::class, 'toggleWishlist'])->middleware('auth');
Route::post('/profile/order/cancel/{orderId}', [ProfileController::class, 'cancelOrder'])->middleware('auth');
Route::get('/flash-sale', function () {
    return view('storefront.flash-sale');
});
Route::post('/api/chatbot', [ChatbotController::class, 'handleChat']);

// Nhóm Sản phẩm (Đã trỏ vào thư mục con products)
Route::get('/products', function (Request $request) {
    $today = Carbon::today()->toDateString();

    $hasGenderCol = Schema::hasTable('products') && Schema::hasColumn('products', 'gender');
    $hasBrandCol = Schema::hasTable('products') && Schema::hasColumn('products', 'brand_id');
    $hasVariantTable = Schema::hasTable('product_variants');

    $relations = [
        'category',
        'promotion' => function ($q) use ($today) {
            $q->where('status', 'active')
                ->where(function ($sub) use ($today) {
                    $sub->whereNull('start_date')->orWhere('start_date', '<=', $today);
                })
                ->where(function ($sub) use ($today) {
                    $sub->whereNull('end_date')->orWhere('end_date', '>=', $today);
                });
        },
    ];
    if ($hasBrandCol) {
        $relations[] = 'brand';
    }
    if ($hasVariantTable) {
        $relations[] = 'variants';
    }

    $query = Product::query()
        ->where('status', 'active')
        ->with($relations);

    // 1. Tìm kiếm từ khóa (tên hoặc SKU)
    if ($request->filled('q')) {
        $keyword = trim((string) $request->query('q'));
        $query->where(function ($q) use ($keyword) {
            $q->where('name', 'like', '%' . $keyword . '%')
                ->orWhere('sku', 'like', '%' . $keyword . '%');
        });
    }

    // 2. Lọc theo 1 hoặc nhiều danh mục (category=1 hoặc categories[]=1&categories[]=2)
    $categoryIds = collect();
    if ($request->filled('category')) {
        $catParam = $request->query('category');
        if (is_numeric($catParam)) {
            $categoryIds->push((int) $catParam);
        } elseif (!in_array($catParam, ['new', 'khac'], true)) {
            $matched = Category::where('status', 'active')
                ->where('name', 'like', '%' . str_replace('-', ' ', (string) $catParam) . '%')
                ->first();
            if ($matched) {
                $categoryIds->push($matched->id);
            }
        }
    }
    if ($request->filled('categories') && is_array($request->query('categories'))) {
        foreach ($request->query('categories') as $cid) {
            if (is_numeric($cid)) {
                $categoryIds->push((int) $cid);
            }
        }
    }
    $categoryIds = $categoryIds->unique()->values();
    if ($categoryIds->isNotEmpty()) {
        $query->whereIn('category_id', $categoryIds->all());
    }

    // 3. Lọc theo giới tính (nam -> male, nu -> female, unisex)
    $genderParam = strtolower((string) $request->query('gender', 'all'));
    if ($hasGenderCol && in_array($genderParam, ['nam', 'male', 'nu', 'female', 'unisex'], true)) {
        $dbGender = match ($genderParam) {
            'nam', 'male' => 'male',
            'nu', 'female' => 'female',
            default => 'unisex',
        };
        $query->whereIn('gender', [$dbGender, 'unisex']);
    }

    // 4. Lọc theo thương hiệu
    $brandId = $request->filled('brand') && is_numeric($request->query('brand'))
        ? (int) $request->query('brand')
        : null;
    if ($hasBrandCol && $brandId) {
        $query->where('brand_id', $brandId);
    }

    // 5. Lọc theo màu sắc / kích thước (qua bảng product_variants)
    $colorParam = trim((string) $request->query('color', ''));
    $sizeParam = trim((string) $request->query('size', ''));
    if ($hasVariantTable && ($colorParam !== '' || $sizeParam !== '')) {
        $query->whereHas('variants', function ($vq) use ($colorParam, $sizeParam) {
            if ($colorParam !== '') {
                $vq->where('color', $colorParam);
            }
            if ($sizeParam !== '') {
                $vq->where('size', $sizeParam);
            }
        });
    }

    // 6. Lọc theo khoảng giá
    $minPrice = $request->filled('min_price') && is_numeric($request->query('min_price'))
        ? (float) $request->query('min_price')
        : null;
    $maxPrice = $request->filled('max_price') && is_numeric($request->query('max_price'))
        ? (float) $request->query('max_price')
        : null;

    if ($minPrice !== null) {
        $query->where('price', '>=', $minPrice);
    }
    if ($maxPrice !== null) {
        $query->where('price', '<=', $maxPrice);
    }

    // 7. Sắp xếp
    $sort = (string) $request->query('sort', 'latest');
    if ($sort === 'bestseller') {
        $soldSub = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->where('orders.status', '!=', 'cancelled')
            ->select('order_items.product_id', DB::raw('SUM(order_items.quantity) as total_sold'))
            ->groupBy('order_items.product_id');

        $query->leftJoinSub($soldSub, 'sales', function ($join) {
            $join->on('products.id', '=', 'sales.product_id');
        })
            ->select('products.*', DB::raw('COALESCE(sales.total_sold, 0) as sold_count'))
            ->orderByDesc('sold_count')
            ->latest('products.created_at');
    } elseif ($sort === 'price_asc') {
        $query->orderBy('price', 'asc');
    } elseif ($sort === 'price_desc') {
        $query->orderBy('price', 'desc');
    } else {
        $query->latest('created_at');
    }

    $products = $query->get();
    $categories = Category::where('status', 'active')->orderBy('name')->get();
    $brands = Schema::hasTable('brands') ? Brand::where('status', 'active')->orderBy('name')->get() : collect();
    $colors = $hasVariantTable ? ProductVariant::select('color')->distinct()->pluck('color') : collect();
    $sizes = $hasVariantTable ? ProductVariant::select('size')->distinct()->pluck('size') : collect();

    $wishlistedIds = Auth::check()
        ? Wishlist::where('user_id', Auth::id())->pluck('product_id')->all()
        : [];

    return view('storefront.products.index', compact(
        'products',
        'categories',
        'brands',
        'colors',
        'sizes',
        'wishlistedIds',
        'categoryIds',
        'genderParam',
        'brandId',
        'colorParam',
        'sizeParam',
        'minPrice',
        'maxPrice',
        'sort'
    ));
});

Route::get('/products/{id}', function ($id) {
    $today = Carbon::today()->toDateString();

    $promotionLoader = function ($q) use ($today) {
        $q->where('status', 'active')
            ->where(function ($sub) use ($today) {
                $sub->whereNull('start_date')->orWhere('start_date', '<=', $today);
            })
            ->where(function ($sub) use ($today) {
                $sub->whereNull('end_date')->orWhere('end_date', '>=', $today);
            });
    };

    $product = Product::with(['category', 'promotion' => $promotionLoader])
        ->where('status', 'active')
        ->findOrFail($id);

    $relatedProducts = Product::query()
        ->where('status', 'active')
        ->where('id', '!=', $product->id)
        ->when($product->category_id, function ($q) use ($product) {
            $q->orderByRaw('CASE WHEN category_id = ? THEN 0 ELSE 1 END', [$product->category_id]);
        })
        ->with(['category', 'promotion' => $promotionLoader])
        ->latest('created_at')
        ->take(6)
        ->get();

    $wishlistedIds = Auth::check()
        ? Wishlist::where('user_id', Auth::id())->pluck('product_id')->all()
        : [];

    return view('storefront.products.show', compact(
        'product',
        'relatedProducts',
        'wishlistedIds'
    ));
})->name('product.show');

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

Route::middleware('auth')->group(function () {

    Route::post('/checkout/zalopay/create', [CheckoutController::class, 'createSandboxOrder'])->name('checkout.zalopay.create');
    Route::get('/checkout/zalopay/return', [CheckoutController::class, 'zalopayCallback'])->name('checkout.zalopay.callback');

});
