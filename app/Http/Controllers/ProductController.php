<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Wishlist;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    /**
     * Chuẩn hóa đường dẫn ảnh sản phẩm từ public/images/products
     */
    public static function resolveImage(?string $path): string
    {
        $fallback = 'https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?q=80&w=800';
        if (empty($path)) {
            return $fallback;
        }

        $trimmed = trim($path);
        if (Str::startsWith($trimmed, ['http://', 'https://'])) {
            return $trimmed;
        }

        $cleanPath = ltrim($trimmed, '/');
        $productImgRel = 'images/products/' . basename($cleanPath);

        if (Str::startsWith($cleanPath, 'images/products/') && file_exists(public_path($cleanPath))) {
            return asset($cleanPath);
        }
        if (file_exists(public_path($productImgRel))) {
            return asset($productImgRel);
        }
        if (file_exists(public_path($cleanPath))) {
            return asset($cleanPath);
        }

        return asset('images/products/' . basename($cleanPath));
    }

    /**
     * Danh sách sản phẩm kèm bộ lọc, sắp xếp và phân trang
     */
    public function index(Request $request)
    {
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
            ->where('products.status', 'active')
            ->with($relations);

        // 1. Tìm kiếm từ khóa (tên hoặc SKU)
        if ($request->filled('q')) {
            $keyword = trim((string) $request->query('q'));
            $query->where(function ($q) use ($keyword) {
                $q->where('products.name', 'like', '%' . $keyword . '%')
                    ->orWhere('products.sku', 'like', '%' . $keyword . '%');
            });
        }

        // 2. Lọc theo 1 hoặc nhiều danh mục
        $categoryIds = collect();
        if ($request->filled('category')) {
            $catParam = (string) $request->query('category');
            if (is_numeric($catParam)) {
                $categoryIds->push((int) $catParam);
            } elseif (!in_array($catParam, ['new', 'khac'], true)) {
                $keyword = str_replace('-', ' ', $catParam);
                $matchedIds = Category::where('status', 'active')
                    ->where('name', 'like', '%' . $keyword . '%')
                    ->pluck('id');
                $categoryIds = $categoryIds->merge($matchedIds);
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
            $query->whereIn('products.category_id', $categoryIds->all());
        }

        // 3. Lọc theo giới tính
        $genderParam = strtolower((string) $request->query('gender', 'all'));
        if ($hasGenderCol && in_array($genderParam, ['nam', 'male', 'nu', 'female', 'unisex'], true)) {
            $dbGender = match ($genderParam) {
                'nam', 'male' => 'male',
                'nu', 'female' => 'female',
                default => 'unisex',
            };
            $query->whereIn('products.gender', [$dbGender, 'unisex']);
        }

        // 4. Lọc theo thương hiệu
        $brandId = $request->filled('brand') && is_numeric($request->query('brand'))
            ? (int) $request->query('brand')
            : null;
        if ($hasBrandCol && $brandId) {
            $query->where('products.brand_id', $brandId);
        }

        // 5. Lọc theo màu sắc / kích thước (bảng product_variants)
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
            $query->where('products.price', '>=', $minPrice);
        }
        if ($maxPrice !== null) {
            $query->where('products.price', '<=', $maxPrice);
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
            $query->orderBy('products.price', 'asc');
        } elseif ($sort === 'price_desc') {
            $query->orderBy('products.price', 'desc');
        } else {
            $query->latest('products.created_at');
        }

        // Phân trang 15 sản phẩm mỗi trang (giữ nguyên query string bộ lọc)
        $perPage = (int) $request->query('per_page', 15);
        if (!in_array($perPage, [10, 15, 20, 30], true)) {
            $perPage = 15;
        }
        $products = $query->paginate($perPage)->withQueryString();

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
            'sort',
            'perPage'
        ));
    }

    /**
     * Chi tiết sản phẩm (đổ biến thể màu/size, thư viện ảnh, bảng size & sản phẩm liên quan)
     */
    public function show(int $id)
    {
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

        $relations = ['category', 'promotion' => $promotionLoader];
        if (Schema::hasTable('brands')) {
            $relations[] = 'brand';
        }
        if (Schema::hasTable('product_variants')) {
            $relations[] = 'variants';
        }

        $product = Product::with($relations)
            ->where('status', 'active')
            ->findOrFail($id);

        // Lấy thêm ảnh phụ từ bảng product_images nếu có
        $galleryImages = collect([self::resolveImage($product->image)]);
        if (Schema::hasTable('product_images')) {
            $extraImages = DB::table('product_images')
                ->where('product_id', $product->id)
                ->orderBy('sort_order')
                ->pluck('image')
                ->map(fn ($img) => self::resolveImage($img));
            $galleryImages = $galleryImages->merge($extraImages)->unique()->values();
        }

        // Chuẩn hóa danh sách biến thể từ product_variants
        $variants = collect($product->variants ?? [])->map(function ($v) use ($product) {
            return [
                'id' => $v->id,
                'color' => $v->color,
                'size' => $v->size,
                'sku' => $v->sku,
                'price' => (float) ($v->price ?? $product->price),
                'quantity' => (int) $v->quantity,
            ];
        })->values();

        // Lấy bảng size từ size_charts phù hợp danh mục/giới tính của sản phẩm
        $sizeCharts = Schema::hasTable('size_charts')
            ? DB::table('size_charts')
                ->whereIn('gender', [$product->gender ?? 'unisex', 'unisex'])
                ->when($product->category_id, function ($q) use ($product) {
                    $q->where(function ($sub) use ($product) {
                        $sub->where('category_id', $product->category_id)->orWhereNull('category_id');
                    })->orderByRaw('CASE WHEN category_id = ? THEN 0 ELSE 1 END', [$product->category_id]);
                })
                ->orderBy('sort_order')
                ->get()
            : collect();

        $relatedProducts = Product::query()
            ->where('status', 'active')
            ->where('id', '!=', $product->id)
            ->when($product->category_id, function ($q) use ($product) {
                $q->orderByRaw('CASE WHEN category_id = ? THEN 0 ELSE 1 END', [$product->category_id]);
            })
            ->with(['category', 'promotion' => $promotionLoader])
            ->latest('created_at')
            ->take(5)
            ->get();

        $wishlistedIds = Auth::check()
            ? Wishlist::where('user_id', Auth::id())->pluck('product_id')->all()
            : [];

        $isWishlisted = in_array($product->id, $wishlistedIds, true);
        $savedBodyProfile = session('user_body_profile', ['height' => '', 'weight' => '']);

        return view('storefront.products.show', compact(
            'product',
            'variants',
            'galleryImages',
            'sizeCharts',
            'relatedProducts',
            'wishlistedIds',
            'isWishlisted',
            'savedBodyProfile'
        ));
    }
}