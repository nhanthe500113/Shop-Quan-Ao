<?php

namespace Database\Seeders;

use App\Models\Coupon;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\PaymentHistory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Đơn hàng mẫu: đủ 5 trạng thái đơn, đủ phương thức COD / BANKING / ZALOPAY / MOMO,
 * có dùng mã giảm giá, có đơn chờ chuyển khoản, đơn thanh toán thất bại... để test mọi màn hình.
 * Giá, phí ship, tổng tiền, tồn kho, hoá đơn đều được TÍNH LẠI từ dữ liệu (không gõ tay) nên luôn khớp.
 */
class OrderSeeder extends Seeder
{
    /** Chuỗi trạng thái đơn đi qua theo từng trạng thái cuối. */
    private const PATHS = [
        'pending' => ['pending'],
        'confirmed' => ['pending', 'confirmed'],
        'shipping' => ['pending', 'confirmed', 'shipping'],
        'completed' => ['pending', 'confirmed', 'shipping', 'completed'],
        'cancelled' => ['pending', 'cancelled'],
    ];

    public function run(): void
    {
        $ngan = User::where('email', 'ngan.bui@example.com')->firstOrFail();
        $khoa = User::where('email', 'khoa.tran@example.com')->firstOrFail();
        $ha = User::where('email', 'ha.le@example.com')->firstOrFail();

        $orders = [
            // ---- Ngân
            ['user' => $ngan, 'daysAgo' => 20, 'method' => 'COD', 'pay' => 'paid', 'status' => 'completed', 'coupon' => null,
                'note' => 'Giao giờ hành chính giúp mình',
                'items' => [['RC-TEE-001', 'Trắng', 'M', 2], ['RC-SHORT-002', 'Be', 'L', 1]]],
            ['user' => $ngan, 'daysAgo' => 12, 'method' => 'ZALOPAY', 'pay' => 'paid', 'status' => 'completed', 'coupon' => 'WELCOME10',
                'items' => [['RC-JKT-002', 'Đen', 'L', 1]]],
            ['user' => $ngan, 'daysAgo' => 6, 'method' => 'BANKING', 'pay' => 'paid', 'status' => 'shipping', 'coupon' => null,
                'items' => [['RC-SHORT-001', 'Đen', 'M', 1], ['RC-HAT-001', 'Đen', 'Free size', 1]]],
            ['user' => $ngan, 'daysAgo' => 3, 'method' => 'COD', 'pay' => 'pending', 'status' => 'pending', 'coupon' => null,
                'items' => [['RC-JKT-001', 'Đen', 'XL', 1]]],
            ['user' => $ngan, 'daysAgo' => 1, 'method' => 'ZALOPAY', 'pay' => 'failed', 'status' => 'cancelled', 'coupon' => null,
                'note' => 'Thanh toán ZaloPay không thành công',
                'items' => [['RC-TEE-002', 'Đen', 'M', 1]]],

            // ---- Khoa
            ['user' => $khoa, 'daysAgo' => 15, 'method' => 'ZALOPAY', 'pay' => 'paid', 'status' => 'completed', 'coupon' => 'RC50',
                'items' => [['RC-JEAN-001', 'Xanh Denim', 'L', 1], ['RC-POLO-001', 'Xanh Navy', 'L', 2]]],
            ['user' => $khoa, 'daysAgo' => 2, 'method' => 'BANKING', 'pay' => 'pending', 'status' => 'pending', 'coupon' => 'GIAM30K',
                'note' => 'Chờ khách chuyển khoản',
                'items' => [['RC-SHOE-001', 'Trắng', '42', 1]]],
            ['user' => $khoa, 'daysAgo' => 8, 'method' => 'COD', 'pay' => 'failed', 'status' => 'cancelled', 'coupon' => null,
                'note' => 'Khách tự huỷ đơn',
                'items' => [['RC-PANT-001', 'Be', 'L', 1]]],

            // ---- Hà
            ['user' => $ha, 'daysAgo' => 4, 'method' => 'MOMO', 'pay' => 'paid', 'status' => 'confirmed', 'coupon' => null,
                'items' => [['RC-DRESS-001', 'Đỏ Đô', 'M', 1], ['RC-BAG-001', 'Be', 'Free size', 1]]],
            ['user' => $ha, 'daysAgo' => 0, 'method' => 'COD', 'pay' => 'pending', 'status' => 'pending', 'coupon' => null,
                'items' => [['RC-HAT-001', 'Be', 'Free size', 1]]], // 149.000đ < 299.000đ -> bị tính phí ship 30.000đ
        ];

        foreach ($orders as $spec) {
            $this->createOrder($spec);
        }

        // Đồng bộ lại tổng tồn kho sản phẩm sau khi trừ kho theo các đơn
        foreach (Product::has('variants')->get() as $product) {
            $product->syncStockFromVariants();
        }
    }

    private function createOrder(array $spec): void
    {
        /** @var User $user */
        $user = $spec['user'];
        $date = Carbon::now()->subDays($spec['daysAgo'])->setTime($spec['daysAgo'] === 0 ? max(0, (int) Carbon::now()->format('H') - 1) : 14, 30, 0);
        $final = $spec['status'];
        $cancelled = $final === 'cancelled';

        // --- Dòng hàng (giá lấy từ DB: giá biến thể nếu có, không thì giá sản phẩm)
        $lines = [];
        $subtotal = 0.0;
        foreach ($spec['items'] as [$sku, $color, $size, $qty]) {
            $product = Product::where('sku', $sku)->firstOrFail();
            $variant = ProductVariant::where('product_id', $product->id)->where('color', $color)->where('size', $size)->first();
            if (!$variant) {
                throw new RuntimeException("Seeder: không có biến thể $sku / $color / $size");
            }
            if (!$cancelled && $variant->quantity < $qty) {
                throw new RuntimeException("Seeder: biến thể $sku / $color / $size không đủ tồn kho để tạo đơn mẫu");
            }

            $price = $variant->price !== null ? (float) $variant->price : (float) $product->price;
            $lines[] = compact('product', 'variant', 'qty', 'price');
            $subtotal += $price * $qty;
        }

        $shipping = $subtotal >= 299000 ? 0.0 : 30000.0;

        // --- Mã giảm giá (tính bằng đúng logic của Coupon::evaluate)
        $discount = 0.0;
        $couponCode = null;
        if (!empty($spec['coupon'])) {
            $coupon = Coupon::findByCode($spec['coupon']);
            [$ok, $discount, $msg] = $coupon->evaluate($subtotal);
            if (!$ok) {
                throw new RuntimeException("Seeder: mã {$spec['coupon']} không hợp lệ cho đơn mẫu: $msg");
            }
            $couponCode = $coupon->code;
            if (!$cancelled) {
                $coupon->increment('used_count');
            }
        }

        $total = max(0, $subtotal + $shipping - $discount);

        $order = Order::create([
            'user_id' => $user->id,
            'receiver_name' => $user->name,
            'receiver_phone' => $user->phone,
            'order_date' => $date,
            'shipping_address' => $user->address,
            'note' => $spec['note'] ?? null,
            'subtotal' => $subtotal,
            'shipping_fee' => $shipping,
            'discount_amount' => $discount,
            'coupon_code' => $couponCode,
            'total_amount' => $total,
            'status' => $final,
            'created_at' => $date,
            'updated_at' => $date,
        ]);

        foreach ($lines as $l) {
            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $l['product']->id,
                'variant_id' => $l['variant']->id,
                'product_name' => $l['product']->name,
                'color' => $l['variant']->color,
                'size' => $l['variant']->size,
                'quantity' => $l['qty'],
                'price' => $l['price'],
                'subtotal' => $l['price'] * $l['qty'],
            ]);

            if (!$cancelled) {
                $l['variant']->decrement('quantity', $l['qty']); // đơn chưa huỷ thì đã trừ kho
            }
        }

        // --- Lịch sử trạng thái đơn
        $path = self::PATHS[$final];
        $labels = [
            'pending' => 'Đơn hàng được tạo',
            'confirmed' => 'Cửa hàng xác nhận đơn',
            'shipping' => 'Đơn hàng đã giao cho đơn vị vận chuyển',
            'completed' => 'Giao hàng thành công',
            'cancelled' => $spec['method'] === 'ZALOPAY' ? 'Thanh toán ZaloPay thất bại, đơn bị huỷ' : 'Đơn hàng bị huỷ',
        ];
        $prev = null;
        foreach ($path as $step => $status) {
            OrderStatusHistory::create([
                'order_id' => $order->id,
                'old_status' => $prev,
                'new_status' => $status,
                'note' => $labels[$status],
                'changed_by' => in_array($status, ['confirmed', 'shipping', 'completed'], true)
                    ? User::where('role', 'admin')->value('id')
                    : null,
                'created_at' => $date->copy()->addHours(6 * $step),
            ]);
            $prev = $status;
        }

        // --- Thanh toán + lịch sử thanh toán + hoá đơn
        $payStatus = $spec['pay'];
        $paidAt = $payStatus === 'paid'
            ? ($spec['method'] === 'COD' ? $date->copy()->addHours(6 * (count($path) - 1)) : $date->copy()->addMinutes(5))
            : null;

        $payment = Payment::create([
            'order_id' => $order->id,
            'amount' => $total,
            'payment_method' => $spec['method'],
            'payment_status' => $payStatus,
            'transaction_code' => $this->transactionCode($spec['method'], $order, $date),
            'payment_date' => $paidAt,
            'created_at' => $date,
            'updated_at' => $paidAt ?? $date,
        ]);

        PaymentHistory::create([
            'payment_id' => $payment->id,
            'old_status' => null,
            'new_status' => 'pending',
            'note' => 'Khởi tạo giao dịch ' . $spec['method'],
            'created_at' => $date,
        ]);
        if ($payStatus !== 'pending') {
            PaymentHistory::create([
                'payment_id' => $payment->id,
                'old_status' => 'pending',
                'new_status' => $payStatus,
                'note' => $payStatus === 'paid' ? 'Xác nhận thanh toán thành công' : 'Giao dịch thất bại / bị huỷ',
                'created_at' => $paidAt ?? $date->copy()->addMinutes(15),
            ]);
        }

        if ($payStatus === 'paid') {
            Invoice::create([
                'payment_id' => $payment->id,
                'invoice_number' => 'INV' . str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT),
                'issued_date' => $paidAt,
                'total_amount' => $total,
                'created_at' => $paidAt,
                'updated_at' => $paidAt,
            ]);
        }
    }

    private function transactionCode(string $method, Order $order, Carbon $date): string
    {
        return match ($method) {
            // Cùng định dạng app_trans_id của ZaloPay: yymmdd_xxxxx
            'ZALOPAY' => $date->format('ymd') . '_' . ($date->timestamp * 1000) . Str::upper(Str::random(3)),
            'BANKING' => 'RC' . $order->id, // nội dung chuyển khoản khách nhập
            'MOMO' => 'MOMO' . $date->format('ymdHis') . $order->id,
            default => 'RC_' . $date->format('ymd') . '_' . $order->id . '_' . Str::upper(Str::random(4)),
        };
    }
}
