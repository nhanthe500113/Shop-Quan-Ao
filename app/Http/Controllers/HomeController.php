<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Wishlist;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    public function index()
    {
        $today = Carbon::today()->toDateString();

        // 1. Hàng mới lên kệ (lấy kèm category & promotion đang hiệu lực nếu có)
        $newProducts = Product::query()
            ->where('status', 'active')
            ->with([
                'category',
                'promotion' => function ($query) use ($today) {
                    $query->where('status', 'active')
                        ->where(function ($q) use ($today) {
                            $q->whereNull('start_date')->orWhere('start_date', '<=', $today);
                        })
                        ->where(function ($q) use ($today) {
                            $q->whereNull('end_date')->orWhere('end_date', '>=', $today);
                        });
                },
            ])
            ->latest('created_at')
            ->take(8)
            ->get();

        // 2. Sản phẩm bán chạy dựa trên tổng số lượng đã đặt (bỏ đơn cancelled)
        $soldAggregates = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->where('orders.status', '!=', 'cancelled')
            ->select('order_items.product_id', DB::raw('SUM(order_items.quantity) as total_sold'))
            ->groupBy('order_items.product_id')
            ->orderByDesc('total_sold')
            ->take(8)
            ->get();

        if ($soldAggregates->isNotEmpty()) {
            $soldMap = $soldAggregates->pluck('total_sold', 'product_id');
            $orderedIds = $soldAggregates->pluck('product_id')->all();

            $bestSellers = Product::query()
                ->where('status', 'active')
                ->whereIn('id', $orderedIds)
                ->with([
                    'category',
                    'promotion' => function ($query) use ($today) {
                        $query->where('status', 'active')
                            ->where(function ($q) use ($today) {
                                $q->whereNull('start_date')->orWhere('start_date', '<=', $today);
                            })
                            ->where(function ($q) use ($today) {
                                $q->whereNull('end_date')->orWhere('end_date', '>=', $today);
                            });
                    },
                ])
                ->get()
                ->sortBy(fn ($product) => array_search($product->id, $orderedIds))
                ->values()
                ->map(function ($product) use ($soldMap) {
                    $product->sold_count = (int) ($soldMap[$product->id] ?? 0);
                    return $product;
                });
        } else {
            // Fallback khi chưa có đơn hàng: lấy theo sản phẩm còn nhiều hàng / mới nhất
            $bestSellers = Product::query()
                ->where('status', 'active')
                ->with([
                    'category',
                    'promotion' => function ($query) use ($today) {
                        $query->where('status', 'active')
                            ->where(function ($q) use ($today) {
                                $q->whereNull('start_date')->orWhere('start_date', '<=', $today);
                            })
                            ->where(function ($q) use ($today) {
                                $q->whereNull('end_date')->orWhere('end_date', '>=', $today);
                            });
                    },
                ])
                ->orderByDesc('quantity')
                ->latest('created_at')
                ->take(8)
                ->get();
        }

        // 3. Danh mục đang hoạt động để map nhanh link lọc danh mục
        $categories = Category::query()
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        // 4. Danh sách product_id đã yêu thích của user hiện tại
        $wishlistedIds = Auth::check()
            ? Wishlist::where('user_id', Auth::id())->pluck('product_id')->all()
            : [];

        return view('storefront.home', compact(
            'newProducts',
            'bestSellers',
            'categories',
            'wishlistedIds'
        ));
    }
}