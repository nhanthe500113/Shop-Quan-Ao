<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Models\Product;
use App\Models\Promotion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Trang "Khuyến mãi": 2 phần
 *  1) Mã giảm giá (coupons)         -> AdminCouponController
 *  2) Giảm giá % theo sản phẩm (promotions + products.promotion_id)  -> controller này
 * Giá giảm được áp dụng thật ở giỏ hàng/thanh toán thông qua Product::salePrice().
 */
class AdminPromotionController extends Controller
{
    public function index()
    {
        $promotions = Promotion::withCount('products')->orderByDesc('id')->get();
        $productIdsByPromo = Product::whereNotNull('promotion_id')->get(['id', 'promotion_id'])->groupBy('promotion_id');

        return view('admin.promotions', [
            'couponData' => Coupon::orderByDesc('id')->get()->map(fn (Coupon $c) => AdminCouponController::present($c))->values()->all(),
            'promotionData' => $promotions->map(fn (Promotion $p) => $this->present($p, $productIdsByPromo->get($p->id)?->pluck('id')->all() ?? []))->values()->all(),
            'productData' => Product::with('category')->orderBy('name')->get()->map(fn (Product $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'sku' => $p->sku,
                'category' => $p->category->name ?? '',
                'price' => number_format((float) $p->price, 0, ',', '.') . 'đ',
                'img' => $p->image_url,
                'promotion_id' => $p->promotion_id,
                'status' => $p->status,
            ])->values()->all(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $promotion = DB::transaction(function () use ($data) {
            $promotion = Promotion::create(collect($data)->except('product_ids')->all());
            $this->syncProducts($promotion, $data['product_ids'] ?? []);

            return $promotion;
        });

        return response()->json([
            'success' => true,
            'message' => 'Đã tạo chương trình giảm giá.',
            'promotion' => $this->presentFresh($promotion),
        ]);
    }

    public function update(Request $request, int $id)
    {
        $promotion = Promotion::findOrFail($id);
        $data = $this->validated($request);

        DB::transaction(function () use ($promotion, $data) {
            $promotion->update(collect($data)->except('product_ids')->all());
            $this->syncProducts($promotion, $data['product_ids'] ?? []);
        });

        return response()->json([
            'success' => true,
            'message' => 'Đã cập nhật chương trình giảm giá.',
            'promotion' => $this->presentFresh($promotion),
        ]);
    }

    public function destroy(int $id)
    {
        $promotion = Promotion::findOrFail($id);
        $name = $promotion->name;
        $promotion->delete(); // khoá ngoại ON DELETE SET NULL: sản phẩm tự quay về giá gốc

        return response()->json(['success' => true, 'message' => "Đã xoá chương trình «{$name}». Các sản phẩm đã về giá gốc."]);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:255',
            'discount_percent' => 'required|integer|min:1|max:90',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'status' => 'required|in:active,inactive',
            'product_ids' => 'nullable|array',
            'product_ids.*' => 'integer|exists:products,id',
        ], [
            'name.required' => 'Vui lòng nhập tên chương trình.',
            'discount_percent.required' => 'Vui lòng nhập % giảm giá.',
            'discount_percent.min' => '% giảm giá tối thiểu là 1.',
            'discount_percent.max' => '% giảm giá tối đa là 90.',
            'end_date.after_or_equal' => 'Ngày kết thúc phải sau hoặc bằng ngày bắt đầu.',
        ]);
    }

    /**
     * Một sản phẩm chỉ thuộc 1 chương trình: sản phẩm được chọn sẽ chuyển sang chương trình này,
     * sản phẩm bị bỏ chọn quay về giá gốc.
     */
    private function syncProducts(Promotion $promotion, array $productIds): void
    {
        $ids = array_values(array_unique(array_map('intval', $productIds)));

        Product::where('promotion_id', $promotion->id)->whereNotIn('id', $ids ?: [0])->update(['promotion_id' => null]);
        if ($ids) {
            Product::whereIn('id', $ids)->update(['promotion_id' => $promotion->id]);
        }
    }

    private function presentFresh(Promotion $promotion): array
    {
        $promotion = $promotion->fresh()->loadCount('products');

        return $this->present($promotion, Product::where('promotion_id', $promotion->id)->pluck('id')->all());
    }

    private function present(Promotion $p, array $productIds): array
    {
        return [
            'id' => $p->id,
            'name' => $p->name,
            'discount_percent' => (int) $p->discount_percent,
            'start_date' => $p->start_date?->format('Y-m-d'),
            'end_date' => $p->end_date?->format('Y-m-d'),
            'status' => $p->status,
            'state' => $p->state,
            'product_ids' => array_map('intval', $productIds),
            'product_count' => count($productIds),
            'period_text' => ($p->start_date ? $p->start_date->format('d/m/Y') : 'Ngay lập tức') . ' → ' . ($p->end_date ? $p->end_date->format('d/m/Y') : 'Không giới hạn'),
        ];
    }
}
