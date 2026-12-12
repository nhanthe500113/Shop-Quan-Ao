<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    /**
     * Chuẩn hóa đường dẫn ảnh sản phẩm từ thư mục public/images/products
     */
    private function resolveProductImage(?string $image): string
    {
        if (empty($image)) {
            return asset('images/products/default.png');
        }

        if (str_starts_with($image, 'http://') || str_starts_with($image, 'https://')) {
            return $image;
        }

        $cleanPath = ltrim($image, '/');
        if (str_starts_with($cleanPath, 'images/products/')) {
            return asset($cleanPath);
        }

        return asset('images/products/' . $cleanPath);
    }

    public function index()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        if (!$user) {
            return redirect('/login')->with('error', 'Vui lòng đăng nhập để xem thông tin.');
        }

        // 1. Tải danh sách đơn hàng kèm đầy đủ sản phẩm (order_items), thanh toán (payments) và lịch sử trạng thái
        $orders = DB::table('orders')
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->get();

        $orderIds = $orders->pluck('id')->all();

        $itemsByOrder = DB::table('order_items')
            ->leftJoin('products', 'order_items.product_id', '=', 'products.id')
            ->whereIn('order_items.order_id', $orderIds)
            ->select(
                'order_items.*',
                'products.image as product_image',
                'products.name as current_product_name'
            )
            ->get()
            ->groupBy('order_id');

        $paymentsByOrder = DB::table('payments')
            ->whereIn('order_id', $orderIds)
            ->orderByDesc('id')
            ->get()
            ->keyBy('order_id');

        $historyByOrder = Schema::hasTable('order_status_history')
            ? DB::table('order_status_history')
                ->whereIn('order_id', $orderIds)
                ->orderBy('created_at')
                ->get()
                ->groupBy('order_id')
            : collect();

        $ordersFormatted = $orders->map(function ($order) use ($itemsByOrder, $paymentsByOrder, $historyByOrder) {
            $statusMap = [
                'pending' => [
                    'tab' => 'processing',
                    'text' => 'Chờ xác nhận',
                    'color' => 'text-[#FFB703] bg-amber-50',
                    'icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
                ],
                'confirmed' => [
                    'tab' => 'processing',
                    'text' => 'Đã xác nhận',
                    'color' => 'text-indigo-600 bg-indigo-50',
                    'icon' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
                ],
                'shipping' => [
                    'tab' => 'shipping',
                    'text' => 'Đang giao hàng',
                    'color' => 'text-[#0068FF] bg-blue-50',
                    'icon' => 'M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4',
                ],
                'completed' => [
                    'tab' => 'completed',
                    'text' => 'Đã giao thành công',
                    'color' => 'text-emerald-600 bg-emerald-50',
                    'icon' => 'M5 13l4 4L19 7',
                ],
                'cancelled' => [
                    'tab' => 'cancelled',
                    'text' => 'Đã hủy',
                    'color' => 'text-red-500 bg-red-50',
                    'icon' => 'M6 18L18 6M6 6l12 12',
                ],
            ];

            $meta = $statusMap[$order->status] ?? $statusMap['pending'];

            $rawItems = $itemsByOrder->get($order->id, collect());
            $items = $rawItems->map(function ($item) {
                $variantParts = array_filter([$item->color ?? null, $item->size ?? null]);
                return [
                    'product_id' => $item->product_id,
                    'name' => $item->product_name ?: ($item->current_product_name ?: 'Sản phẩm thời trang'),
                    'variant' => !empty($variantParts) ? implode(' - ', $variantParts) : 'Tiêu chuẩn',
                    'qty' => (int) $item->quantity,
                    'price' => number_format((float) $item->price, 0, ',', '.') . 'đ',
                    'subtotal' => number_format((float) $item->subtotal, 0, ',', '.') . 'đ',
                    'img' => $this->resolveProductImage($item->product_image),
                ];
            })->values();

            $firstItem = $items->first();
            $payment = $paymentsByOrder->get($order->id);

            $paymentMethodLabels = [
                'COD' => 'Thanh toán khi nhận hàng (COD)',
                'BANKING' => 'Chuyển khoản ngân hàng',
                'MOMO' => 'Ví điện tử MoMo',
                'ZALOPAY' => 'Ví điện tử ZaloPay',
            ];
            $paymentMethod = $payment
                ? ($paymentMethodLabels[$payment->payment_method] ?? $payment->payment_method)
                : 'Thanh toán khi nhận hàng (COD)';
            $isPaid = $payment ? ($payment->payment_status === 'paid') : ($order->status === 'completed');

            $histories = $historyByOrder->get($order->id, collect())->map(function ($h) {
                return [
                    'status' => $h->new_status,
                    'note' => $h->note ?: 'Cập nhật trạng thái đơn hàng',
                    'time' => date('d/m/Y H:i', strtotime($h->created_at)),
                ];
            })->values();

            return [
                'id' => 'RC-' . $order->id,
                'db_id' => $order->id,
                'date' => $order->order_date
                    ? date('d/m/Y - H:i', strtotime($order->order_date))
                    : date('d/m/Y - H:i', strtotime($order->created_at)),
                'raw_status' => $order->status,
                'status' => $meta['tab'],
                'can_cancel' => in_array($order->status, ['pending', 'confirmed'], true),
                'statusText' => $meta['text'],
                'color' => $meta['color'],
                'icon' => $meta['icon'],
                'receiver_name' => $order->receiver_name,
                'receiver_phone' => $order->receiver_phone,
                'shipping_address' => $order->shipping_address,
                'note' => $order->note,
                'first_product_id' => $firstItem['product_id'] ?? null,
                'name' => $firstItem['name'] ?? 'Đơn hàng #' . $order->id,
                'variant' => $firstItem['variant'] ?? 'Tiêu chuẩn',
                'qty' => $firstItem['qty'] ?? 1,
                'extra_items_count' => max(0, $items->count() - 1),
                'items' => $items,
                'price' => $firstItem['price'] ?? '0đ',
                'subtotal' => number_format((float) $order->subtotal, 0, ',', '.') . 'đ',
                'shipping_fee' => (float) $order->shipping_fee > 0
                    ? number_format((float) $order->shipping_fee, 0, ',', '.') . 'đ'
                    : 'Miễn phí',
                'discount_amount' => (float) $order->discount_amount > 0
                    ? '-' . number_format((float) $order->discount_amount, 0, ',', '.') . 'đ'
                    : null,
                'coupon_code' => $order->coupon_code,
                'total' => number_format((float) $order->total_amount, 0, ',', '.') . 'đ',
                'payment' => $paymentMethod,
                'transaction_code' => $payment->transaction_code ?? null,
                'isPaid' => $isPaid,
                'img' => $firstItem['img'] ?? $this->resolveProductImage(null),
                'histories' => $histories,
            ];
        });

        // 2. Tải danh sách sản phẩm yêu thích thực tế từ DB
        $wishlist = DB::table('wishlists')
            ->join('products', 'wishlists.product_id', '=', 'products.id')
            ->leftJoin('brands', 'products.brand_id', '=', 'brands.id')
            ->where('wishlists.user_id', $user->id)
            ->orderByDesc('wishlists.id')
            ->select(
                'products.id',
                'products.name',
                'products.price',
                'products.image',
                'products.status',
                'brands.name as brand_name'
            )
            ->get()
            ->map(function ($product) {
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'brand' => $product->brand_name,
                    'price' => number_format((float) $product->price, 0, ',', '.') . 'đ',
                    'img' => $this->resolveProductImage($product->image),
                ];
            });

        // 3. Dữ liệu cho tính năng đặc trưng: Tư vấn chọn size từ bảng size_charts & categories
        $categories = Category::where('status', 'active')->orderBy('name')->get(['id', 'name']);
        $sizeCharts = Schema::hasTable('size_charts')
            ? DB::table('size_charts')
                ->leftJoin('categories', 'size_charts.category_id', '=', 'categories.id')
                ->select('size_charts.*', 'categories.name as category_name')
                ->orderBy('size_charts.sort_order')
                ->get()
            : collect();

        $savedBodyProfile = session('user_body_profile', [
            'gender' => 'male',
            'category_id' => '',
            'height' => '',
            'weight' => '',
        ]);

        return view('storefront.profile', [
            'user' => $user,
            'hasPassword' => !empty($user->password),
            'orders' => $ordersFormatted,
            'wishlist' => $wishlist,
            'categories' => $categories,
            'sizeCharts' => $sizeCharts,
            'savedBodyProfile' => $savedBodyProfile,
        ]);
    }

    public function update(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Chưa đăng nhập!'], 401);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
        ], [
            'name.required' => 'Vui lòng nhập họ và tên.',
            'name.max' => 'Họ và tên không được vượt quá 100 ký tự.',
            'phone.max' => 'Số điện thoại tối đa 20 ký tự.',
        ]);

        $user->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Cập nhật hồ sơ cá nhân thành công!',
            'user' => $user,
        ]);
    }

    public function updatePassword(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Chưa đăng nhập!'], 401);
        }

        $hasOldPassword = !empty($user->password);

        $rules = [
            'new_password' => ['required', 'string', Password::min(6), 'confirmed'],
        ];
        if ($hasOldPassword) {
            $rules['current_password'] = ['required', 'string'];
        }

        $validated = $request->validate($rules, [
            'current_password.required' => 'Vui lòng nhập mật khẩu hiện tại.',
            'new_password.required' => 'Vui lòng nhập mật khẩu mới.',
            'new_password.min' => 'Mật khẩu mới phải có ít nhất 6 ký tự.',
            'new_password.confirmed' => 'Xác nhận mật khẩu mới không khớp.',
        ]);

        if ($hasOldPassword && !Hash::check($validated['current_password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Mật khẩu hiện tại không chính xác!',
            ], 422);
        }

        $user->update([
            'password' => Hash::make($validated['new_password']),
        ]);

        return response()->json([
            'success' => true,
            'message' => $hasOldPassword ? 'Đổi mật khẩu thành công!' : 'Thiết lập mật khẩu thành công!',
        ]);
    }

    public function toggleWishlist(Request $request, int $productId)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Vui lòng đăng nhập để yêu thích sản phẩm!'], 401);
        }

        Product::findOrFail($productId);

        $exists = DB::table('wishlists')
            ->where('user_id', $user->id)
            ->where('product_id', $productId)
            ->exists();

        if ($exists) {
            DB::table('wishlists')
                ->where('user_id', $user->id)
                ->where('product_id', $productId)
                ->delete();
            $favorited = false;
            $message = 'Đã xóa sản phẩm khỏi danh sách yêu thích!';
        } else {
            DB::table('wishlists')->insert([
                'user_id' => $user->id,
                'product_id' => $productId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $favorited = true;
            $message = 'Đã thêm sản phẩm vào danh sách yêu thích!';
        }

        return response()->json([
            'success' => true,
            'favorited' => $favorited,
            'message' => $message,
        ]);
    }

    public function cancelOrder(Request $request, int $orderId)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Chưa đăng nhập!'], 401);
        }

        $order = Order::where('user_id', $user->id)->where('id', $orderId)->firstOrFail();

        if (!in_array($order->status, ['pending', 'confirmed'], true)) {
            return response()->json(['success' => false, 'message' => 'Không thể hủy đơn hàng ở trạng thái này!'], 400);
        }

        DB::transaction(function () use ($order, $user) {
            $oldStatus = $order->status;
            $order->update(['status' => 'cancelled']);

            // Hoàn lại tồn kho sản phẩm và biến thể
            $items = DB::table('order_items')->where('order_id', $order->id)->get();
            foreach ($items as $item) {
                if ($item->variant_id) {
                    DB::table('product_variants')
                        ->where('id', $item->variant_id)
                        ->increment('quantity', $item->quantity);
                }
                if ($item->product_id) {
                    DB::table('products')
                        ->where('id', $item->product_id)
                        ->increment('quantity', $item->quantity);
                }
            }

            // Ghi lịch sử thay đổi trạng thái đơn hàng
            if (Schema::hasTable('order_status_history')) {
                DB::table('order_status_history')->insert([
                    'order_id' => $order->id,
                    'old_status' => $oldStatus,
                    'new_status' => 'cancelled',
                    'note' => 'Khách hàng tự hủy đơn từ trang hồ sơ cá nhân',
                    'changed_by' => $user->id,
                    'created_at' => now(),
                ]);
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Đơn hàng đã được hủy và hoàn tồn kho thành công!',
        ]);
    }

    public function adviseSize(Request $request)
    {
        $validated = $request->validate([
            'gender' => 'required|in:male,female,unisex',
            'category_id' => 'nullable|integer',
            'height' => 'required|numeric|min:120|max:220',
            'weight' => 'required|numeric|min:30|max:160',
        ], [
            'height.required' => 'Vui lòng nhập chiều cao (cm).',
            'height.min' => 'Chiều cao tối thiểu 120 cm.',
            'height.max' => 'Chiều cao tối đa 220 cm.',
            'weight.required' => 'Vui lòng nhập cân nặng (kg).',
            'weight.min' => 'Cân nặng tối thiểu 30 kg.',
            'weight.max' => 'Cân nặng tối đa 160 kg.',
        ]);

        // Lưu hồ sơ số đo vào session để tái sử dụng
        session(['user_body_profile' => $validated]);

        $height = (float) $validated['height'];
        $weight = (float) $validated['weight'];
        $gender = $validated['gender'];
        $categoryId = $validated['category_id'] ?? null;

        $query = DB::table('size_charts')
            ->whereIn('gender', [$gender, 'unisex']);

        if (!empty($categoryId)) {
            $query->where(function ($q) use ($categoryId) {
                $q->where('category_id', $categoryId)->orWhereNull('category_id');
            })->orderByRaw('CASE WHEN category_id = ? THEN 0 ELSE 1 END', [$categoryId]);
        }

        $charts = $query->orderBy('sort_order')->get();

        // Tìm size khớp cả chiều cao lẫn cân nặng
        $matched = $charts->first(function ($row) use ($height, $weight) {
            $hOk = (is_null($row->height_min) || $height >= $row->height_min)
                && (is_null($row->height_max) || $height <= $row->height_max);
            $wOk = (is_null($row->weight_min) || $weight >= $row->weight_min)
                && (is_null($row->weight_max) || $weight <= $row->weight_max);
            return $hOk && $wOk;
        });

        // Nếu chưa khớp chính xác tuyệt đối, tính độ lệch gần nhất theo trung điểm chiều cao + cân nặng
        if (!$matched && $charts->isNotEmpty()) {
            $matched = $charts->sortBy(function ($row) use ($height, $weight) {
                $midH = (($row->height_min ?? $height) + ($row->height_max ?? $height)) / 2;
                $midW = (($row->weight_min ?? $weight) + ($row->weight_max ?? $weight)) / 2;
                return abs($height - $midH) + abs($weight - $midW) * 1.5;
            })->first();
        }

        // Gợi ý sản phẩm đang có sẵn size đó trong kho (product_variants)
        $suggestedProducts = [];
        if ($matched) {
            $suggestedProducts = DB::table('products')
                ->join('product_variants', 'products.id', '=', 'product_variants.product_id')
                ->where('products.status', 'active')
                ->where('product_variants.size', $matched->size)
                ->where('product_variants.quantity', '>', 0)
                ->when($gender !== 'unisex', function ($q) use ($gender) {
                    $q->whereIn('products.gender', [$gender, 'unisex']);
                })
                ->when(!empty($categoryId), function ($q) use ($categoryId) {
                    $q->where('products.category_id', $categoryId);
                })
                ->select('products.id', 'products.name', 'products.price', 'products.image')
                ->distinct()
                ->limit(4)
                ->get()
                ->map(function ($p) {
                    return [
                        'id' => $p->id,
                        'name' => $p->name,
                        'price' => number_format((float) $p->price, 0, ',', '.') . 'đ',
                        'img' => $this->resolveProductImage($p->image),
                    ];
                });
        }

        return response()->json([
            'success' => true,
            'recommendation' => $matched,
            'suggested_products' => $suggestedProducts,
            'message' => $matched
                ? "Size phù hợp nhất với bạn là {$matched->size}"
                : 'Chưa có bảng quy đổi phù hợp, vui lòng tham khảo bảng size chuẩn bên dưới.',
        ]);
    }
}