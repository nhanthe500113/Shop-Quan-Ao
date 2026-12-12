<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\PaymentHistory;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class CheckoutController extends Controller
{
    private function getZaloPayConfig(): array
    {
        $serviceConfig = config('services.zalopay', []);

        return [
            'app_id' => (int) ($serviceConfig['app_id'] ?? env('ZALOPAY_APP_ID', 2553)),
            'key1' => (string) ($serviceConfig['key1'] ?? env('ZALOPAY_KEY1', 'PcY4iZIKFCIdgZvA6ueMcMHHUbRLYjPL')),
            'key2' => (string) ($serviceConfig['key2'] ?? env('ZALOPAY_KEY2', 'kLtgPl8HHhfvMuDHPwKfgfsY4Ydm9eIz')),
            'endpoint_create' => (string) ($serviceConfig['create_url'] ?? env('ZALOPAY_CREATE_URL', 'https://sb-openapi.zalopay.vn/v2/create')),
            'endpoint_query' => (string) ($serviceConfig['query_url'] ?? env('ZALOPAY_QUERY_URL', 'https://sb-openapi.zalopay.vn/v2/query')),
            'callback_url' => (string) ($serviceConfig['callback_url'] ?? env('ZALOPAY_CALLBACK_URL', rtrim(env('APP_URL', 'http://127.0.0.1:8000'), '/') . '/checkout/zalopay/webhook')),
        ];
    }

    private function resolveCheckoutItems(CartController $cartController)
    {
        $allItems = $cartController->getCartItems();
        $selection = session()->get('checkout_selection');

        return !empty($selection['keys'])
            ? $allItems->whereIn('key', $selection['keys'])->values()
            : $allItems->values();
    }

    /**
     * Tính tiền theo dữ liệu trong DB. Mã giảm giá lấy từ bảng `coupons`
     * (hết hạn / hết lượt / chưa đủ giá trị tối thiểu thì không được áp dụng).
     */
    private function calculateTotals($items, ?string $requestPromo = null): array
    {
        $selection = session()->get('checkout_selection');
        $subtotal = (float) $items->sum(fn($i) => (float) $i['price'] * (int) $i['qty']);
        $shippingFee = $subtotal >= 299000 ? 0.0 : 30000.0;

        $promoCode = strtoupper(trim((string) ($requestPromo ?: ($selection['promo_code'] ?? ''))));
        $discount = 0.0;
        $coupon = null;
        $couponMessage = null;

        if ($promoCode !== '' && $subtotal > 0) {
            $found = Coupon::findByCode($promoCode);
            if (!$found) {
                $couponMessage = 'Mã giảm giá không tồn tại.';
            } else {
                [$ok, $amount, $couponMessage] = $found->evaluate($subtotal);
                if ($ok) {
                    $coupon = $found;
                    $discount = $amount;
                }
            }
        }

        if (!$coupon) {
            $promoCode = '';
        }

        $total = max(0, $subtotal + $shippingFee - $discount);

        return compact('subtotal', 'shippingFee', 'promoCode', 'discount', 'total', 'coupon', 'couponMessage');
    }

    private function formatFullAddress(array $data): string
    {
        $cityMap = [
            'sg' => 'TP. Hồ Chí Minh',
            'hn' => 'Hà Nội',
            'dn' => 'Đà Nẵng',
        ];
        $districtMap = [
            'q1' => 'Quận 1',
            'q3' => 'Quận 3',
            'tb' => 'Quận Tân Bình',
        ];

        $cityLabel = $cityMap[strtolower((string) $data['city'])] ?? strtoupper((string) $data['city']);
        $districtLabel = $districtMap[strtolower((string) $data['district'])] ?? strtoupper((string) $data['district']);

        return trim($data['address'] . ', ' . $districtLabel . ', ' . $cityLabel);
    }

    private function recordPaymentHistory(int $paymentId, ?string $oldStatus, string $newStatus, string $note): void
    {
        if (class_exists(PaymentHistory::class) && Schema::hasTable('payment_history')) {
            PaymentHistory::create([
                'payment_id' => $paymentId,
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'note' => $note,
            ]);
        }
    }

    private function ensureInvoiceForPayment(Payment $payment, float $total): void
    {
        if (class_exists(Invoice::class) && Schema::hasTable('invoices')) {
            Invoice::updateOrCreate(
                ['payment_id' => $payment->id],
                [
                    'invoice_number' => 'INV' . str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT),
                    'total_amount' => $total,
                ]
            );
        }
    }

    private function clearPurchasedCartItems($items): void
    {
        if (Auth::check() && Schema::hasTable('cart_items')) {
            $itemIds = collect($items)->pluck('item_id')->filter()->all();
            if (!empty($itemIds)) {
                DB::table('cart_items')->whereIn('id', $itemIds)->delete();
            }
        } else {
            $sessionCart = session()->get('guest_cart', []);
            foreach ($items as $item) {
                unset($sessionCart[$item['key']]);
            }
            session()->put('guest_cart', $sessionCart);
        }
    }

    /**
     * Tạo đơn + chi tiết + thanh toán trong 1 transaction:
     * khoá & trừ tồn kho đúng biến thể, ghi nhận mã giảm giá, ghi lịch sử trạng thái.
     *
     * @param array $calc kết quả của calculateTotals()
     */
    private function persistOrder(
        array $data,
        $items,
        array $calc,
        string $paymentMethodDb,
        string $paymentStatusDb,
        string $orderStatusDb,
        ?string $transCode = null,
        bool $clearCart = true
    ): array {
        $fullAddress = $this->formatFullAddress($data);
        $userId = Auth::id();

        return DB::transaction(function () use (
            $data,
            $items,
            $calc,
            $fullAddress,
            $paymentMethodDb,
            $paymentStatusDb,
            $orderStatusDb,
            $transCode,
            $userId,
            $clearCart
        ) {
            // 1. Khoá + kiểm tra + trừ tồn kho, đồng thời chụp lại thông tin để lưu vào order_items
            $lines = [];
            foreach ($items as $item) {
                $product = Product::lockForUpdate()->findOrFail($item['product_id']);
                $qty = (int) $item['qty'];

                if ($qty < 1) {
                    abort(422, 'Số lượng sản phẩm không hợp lệ.');
                }
                if ($product->status !== 'active') {
                    abort(422, "Sản phẩm {$product->name} hiện không còn được bán.");
                }

                $variant = null;
                if (!empty($item['variant_id'])) {
                    $variant = ProductVariant::lockForUpdate()->find($item['variant_id']);
                    if (!$variant || (int) $variant->product_id !== (int) $product->id) {
                        abort(422, "Biến thể của sản phẩm {$product->name} không còn tồn tại.");
                    }
                    if ((int) $variant->quantity < $qty) {
                        abort(422, "{$product->name} ({$variant->color} / {$variant->size}) không đủ tồn kho.");
                    }
                    $variant->decrement('quantity', $qty);
                    $product->syncStockFromVariants();
                } else {
                    if ((int) $product->quantity < $qty) {
                        abort(422, "Sản phẩm {$product->name} không đủ tồn kho.");
                    }
                    $product->decrement('quantity', $qty);
                }

                $lines[] = compact('product', 'variant', 'qty') + ['price' => (float) $item['price']];
            }

            // 2. Mã giảm giá: kiểm tra lại trong transaction (tránh 2 người cùng dùng lượt cuối)
            $couponCode = null;
            if (!empty($calc['coupon'])) {
                $coupon = Coupon::lockForUpdate()->find($calc['coupon']->id);
                [$ok, , $message] = $coupon ? $coupon->evaluate((float) $calc['subtotal']) : [false, 0, 'Mã giảm giá không tồn tại.'];
                if (!$ok) {
                    abort(422, $message);
                }
                $coupon->increment('used_count');
                $couponCode = $coupon->code;
            }

            $total = (float) $calc['total'];

            // 3. Đơn hàng
            $order = Order::create([
                'user_id' => $userId,
                'receiver_name' => $data['name'],
                'receiver_phone' => $data['phone'],
                'order_date' => now(),
                'shipping_address' => $fullAddress,
                'note' => $data['note'] ?? null,
                'subtotal' => $calc['subtotal'],
                'shipping_fee' => $calc['shippingFee'],
                'discount_amount' => $calc['discount'],
                'coupon_code' => $couponCode,
                'total_amount' => $total,
                'status' => $orderStatusDb,
            ]);

            foreach ($lines as $line) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $line['product']->id,
                    'variant_id' => $line['variant']?->id,
                    'product_name' => $line['product']->name,
                    'color' => $line['variant']?->color,
                    'size' => $line['variant']?->size,
                    'quantity' => $line['qty'],
                    'price' => $line['price'],
                    'subtotal' => $line['qty'] * $line['price'],
                ]);
            }

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'old_status' => null,
                'new_status' => $orderStatusDb,
                'note' => 'Đơn hàng được tạo',
            ]);

            // 4. Thanh toán
            $code = $transCode ?: ('RC_' . now()->format('ymd') . '_' . $order->id . '_' . strtoupper(Str::random(4)));

            $payment = Payment::create([
                'order_id' => $order->id,
                'amount' => $total,
                'payment_method' => $paymentMethodDb,
                'payment_status' => $paymentStatusDb,
                'transaction_code' => $code,
                'payment_date' => $paymentStatusDb === 'paid' ? now() : null,
            ]);

            $this->recordPaymentHistory(
                $payment->id,
                null,
                $paymentStatusDb,
                $paymentMethodDb === 'ZALOPAY'
                    ? ("Khởi tạo giao dịch ZaloPay ({$paymentStatusDb}) - Mã: {$code}")
                    : 'Khởi tạo đơn hàng COD'
            );

            if ($paymentStatusDb === 'paid') {
                $this->ensureInvoiceForPayment($payment, $total);
            }

            if ($clearCart) {
                $this->clearPurchasedCartItems($items);
            }

            return [$order, $payment, $code];
        });
    }

    private function settleZaloPayPayment(Payment $payment, bool $isSuccess, string $note): void
    {
        DB::transaction(function () use ($payment, $isSuccess, $note) {
            $lockedPayment = Payment::lockForUpdate()->find($payment->id);
            if (!$lockedPayment || $lockedPayment->payment_status !== 'pending') {
                return;
            }

            if ($isSuccess) {
                $lockedPayment->update([
                    'payment_status' => 'paid',
                    'payment_date' => now(),
                ]);
                Order::find($lockedPayment->order_id)?->changeStatus('confirmed', 'Thanh toán ZaloPay thành công');

                $this->recordPaymentHistory(
                    $lockedPayment->id,
                    'pending',
                    'paid',
                    $note
                );
                $this->ensureInvoiceForPayment($lockedPayment, (float) $lockedPayment->amount);
            } else {
                $lockedPayment->update(['payment_status' => 'failed']);
                // Huỷ đơn: hoàn tồn kho đúng biến thể + hoàn lượt mã giảm giá + ghi lịch sử
                Order::find($lockedPayment->order_id)?->cancel('Thanh toán ZaloPay thất bại hoặc hết hạn');

                $this->recordPaymentHistory(
                    $lockedPayment->id,
                    'pending',
                    'failed',
                    $note
                );
            }
        });
    }

    public function show(CartController $cartController)
    {
        $items = $this->resolveCheckoutItems($cartController);

        if ($items->isEmpty()) {
            return redirect('/cart')->with('error', 'Vui lòng chọn ít nhất một sản phẩm để thanh toán.');
        }

        $calc = $this->calculateTotals($items);
        $user = Auth::user();

        return view('storefront.checkout', [
            'checkoutItems' => $items,
            'subtotal' => $calc['subtotal'],
            'shippingFee' => $calc['shippingFee'],
            'promoCode' => $calc['promoCode'],
            'discount' => $calc['discount'],
            'total' => $calc['total'],
            'prefillUser' => [
                'name' => $user->name ?? '',
                'phone' => $user->phone ?? '',
                'email' => $user->email ?? '',
                'address' => $user->address ?? '',
            ],
        ]);
    }

    /**
     * Chỉ dùng cho COD. ZaloPay KHÔNG đi qua đây: trạng thái "đã thanh toán"
     * chỉ được server đặt sau khi ZaloPay xác nhận (webhook / query).
     */
    public function store(Request $request, CartController $cartController)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['required', 'string', 'max:500'],
            'city' => ['required', 'string', 'max:100'],
            'district' => ['required', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:1000'],
            'payment_method' => ['required', 'in:cod'],
            'promo_code' => ['nullable', 'string', 'max:50'],
        ]);

        $items = $this->resolveCheckoutItems($cartController);
        if ($items->isEmpty()) {
            return response()->json(['message' => 'Giỏ hàng trống hoặc không có sản phẩm được chọn.'], 422);
        }

        $calc = $this->calculateTotals($items, $data['promo_code'] ?? null);

        [$order, , $code] = $this->persistOrder(
            $data,
            $items,
            $calc,
            'COD',
            'pending',
            'pending'
        );

        session()->forget(['checkout_selection', 'zalopay_pending_trans']);

        return response()->json([
            'order_id' => $order->id,
            'transaction_code' => $code,
            'redirect' => url('/order-success/' . $order->id),
        ]);
    }

    /** yymmdd theo giờ VN (ZaloPay bắt buộc đúng ngày GMT+7) + 1 dấu "_" + mã duy nhất. */
    private function newAppTransId(): string
    {
        return now('Asia/Ho_Chi_Minh')->format('ymd') . '_' . (int) round(microtime(true) * 1000) . strtoupper(Str::random(3));
    }

    /**
     * Gọi /v2/query. Trả về: 'paid' | 'pending' | 'failed' | 'error'
     * ZaloPay: return_code 1 = thành công, 2 = thất bại, 3 = chưa thanh toán / đang xử lý.
     */
    private function queryZaloPayStatus(string $appTransId): string
    {
        $config = $this->getZaloPayConfig();
        $mac = hash_hmac('sha256', $config['app_id'] . '|' . $appTransId . '|' . $config['key1'], $config['key1']);

        try {
            $res = Http::asForm()->timeout(12)->post($config['endpoint_query'], [
                'app_id' => $config['app_id'],
                'app_trans_id' => $appTransId,
                'mac' => $mac,
            ]);
        } catch (\Throwable $e) {
            return 'error';
        }

        $result = $res->json();
        if (!is_array($result) || !isset($result['return_code'])) {
            return 'error';
        }

        return match ((int) $result['return_code']) {
            1 => 'paid',
            2 => 'failed',
            3 => 'pending',
            default => 'error',
        };
    }

    /** Dọn giỏ hàng/session sau khi thanh toán thành công (chỉ làm được khi có session của trình duyệt). */
    private function finalizeBrowserSession(string $appTransId): void
    {
        $pending = session()->get('zalopay_pending_trans');
        if (!empty($pending['app_trans_id']) && $pending['app_trans_id'] === $appTransId) {
            $this->clearPurchasedCartItems($pending['cart_items'] ?? []);
            session()->forget(['checkout_selection', 'zalopay_pending_trans']);
        }
    }

    /**
     * Bước 1: tạo đơn + gọi ZaloPay /v2/create, trả về dữ liệu để vẽ QR THẬT.
     */
    public function createSandboxOrder(Request $request, CartController $cartController)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['required', 'string', 'max:500'],
            'city' => ['required', 'string', 'max:100'],
            'district' => ['required', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:1000'],
            'promo_code' => ['nullable', 'string', 'max:50'],
        ]);

        $items = $this->resolveCheckoutItems($cartController);
        if ($items->isEmpty()) {
            return response()->json(['message' => 'Giỏ hàng trống hoặc không có sản phẩm được chọn.'], 422);
        }

        $calc = $this->calculateTotals($items, $data['promo_code'] ?? null);
        $amount = (int) round($calc['total']);
        $config = $this->getZaloPayConfig();
        $appTime = (int) round(microtime(true) * 1000);
        $code = $this->newAppTransId();

        // Tạo lại QR (hết hạn / mở lại popup) -> dùng lại đơn đang pending, chỉ đổi app_trans_id
        // (ZaloPay không cho tạo 2 lần cùng app_trans_id) để không tạo đơn trùng / trừ kho lần nữa.
        $pending = session()->get('zalopay_pending_trans');
        $payment = !empty($pending['order_id'])
            ? Payment::where('order_id', $pending['order_id'])->where('payment_status', 'pending')->first()
            : null;

        if ($payment && (int) round((float) $payment->amount) === $amount) {
            $order = Order::findOrFail($payment->order_id);
            $payment->update(['transaction_code' => $code]);
        } else {
            [$order, $payment] = $this->persistOrder(
                $data, $items, $calc, 'ZALOPAY', 'pending', 'pending', $code,
                false // chưa xoá giỏ hàng, chỉ xoá khi đã thanh toán thành công
            );
        }

        session()->put('zalopay_pending_trans', [
            'app_trans_id' => $code,
            'order_id' => $order->id,
            'amount' => $amount,
            'cart_items' => $items->values()->all(),
        ]);

        $appUser = Auth::check() ? ('User_' . Auth::id()) : ($data['phone'] ?: 'Guest_RedCherry');
        $embedData = json_encode([
            'redirecturl' => route('checkout.zalopay.callback'),
            'order_id' => $order->id,
        ], JSON_UNESCAPED_UNICODE);
        $zpItems = json_encode($items->map(fn($i) => [
            'itemid' => (string) $i['product_id'],
            'itemname' => $i['name'],
            'itemprice' => (int) round((float) $i['price']),
            'itemquantity' => (int) $i['qty'],
        ])->values()->all(), JSON_UNESCAPED_UNICODE);

        // hmac_input = app_id|app_trans_id|app_user|amount|app_time|embed_data|item
        $dataStr = implode('|', [$config['app_id'], $code, $appUser, $amount, $appTime, $embedData, $zpItems]);
        $mac = hash_hmac('sha256', $dataStr, $config['key1']);

        try {
            $response = Http::asForm()->timeout(12)->post($config['endpoint_create'], [
                'app_id' => $config['app_id'],
                'app_trans_id' => $code,
                'app_user' => $appUser,
                'app_time' => $appTime,
                'amount' => $amount,
                'item' => $zpItems,
                'description' => 'RedCherry - Thanh toan don hang #' . $order->id,
                'embed_data' => $embedData,
                'bank_code' => 'zalopayapp', // QR để quét bằng app ZaloPay
                'callback_url' => $config['callback_url'],
                'mac' => $mac,
            ]);
            $result = $response->json();
        } catch (\Throwable $e) {
            report($e);
            $result = null;
        }

        if (is_array($result) && (int) ($result['return_code'] ?? 0) === 1 && !empty($result['order_url'])) {
            return response()->json([
                'order_id' => $order->id,
                'app_trans_id' => $code,
                'order_url' => $result['order_url'],
                'qr_code' => $result['qr_code'] ?? null,
                'amount' => $amount,
                'status_url' => route('checkout.zalopay.status', ['appTransId' => $code]),
            ]);
        }

        return response()->json([
            'message' => ($result['sub_return_message'] ?? $result['return_message'] ?? 'Không thể kết nối cổng ZaloPay Sandbox.'),
            'zalopay' => $result,
            'order_id' => $order->id,
        ], 422);
    }

    /**
     * Bước 2: trình duyệt hỏi trạng thái mỗi ~3s. Server hỏi lại ZaloPay (/v2/query)
     * nên chạy được cả khi webhook không tới được localhost.
     */
    public function zalopayStatus(Request $request, string $appTransId)
    {
        $payment = Payment::where('transaction_code', $appTransId)->first();
        if (!$payment) {
            return response()->json(['status' => 'not_found'], 404);
        }

        $order = Order::find($payment->order_id);
        $pending = session()->get('zalopay_pending_trans');
        $ownsBySession = !empty($pending['app_trans_id']) && $pending['app_trans_id'] === $appTransId;
        $ownsByUser = Auth::check() && $order && (int) $order->user_id === (int) Auth::id();
        if (!$ownsBySession && !$ownsByUser) {
            return response()->json(['status' => 'forbidden'], 403);
        }

        if ($payment->payment_status === 'pending') {
            $remote = $this->queryZaloPayStatus($appTransId);
            if ($remote === 'paid') {
                $this->settleZaloPayPayment($payment, true, 'Xác nhận thanh toán ZaloPay Sandbox (query)');
            } elseif ($remote === 'failed') {
                $this->settleZaloPayPayment($payment, false, 'Giao dịch ZaloPay Sandbox thất bại (query)');
            }
            $payment->refresh();
        }

        if ($payment->payment_status === 'paid') {
            $this->finalizeBrowserSession($appTransId);
        }

        return response()->json([
            'status' => $payment->payment_status, // pending | paid | failed
            'redirect' => url('/order-success/' . $payment->order_id),
        ]);
    }

    /**
     * Webhook server-to-server của ZaloPay (xác thực bằng key2).
     * ZaloPay chỉ gọi khi thanh toán THÀNH CÔNG. Route này phải miễn CSRF và phải là URL public (https).
     */
    public function zalopayWebhook(Request $request)
    {
        $rawData = (string) $request->input('data', '');
        $reqMac = (string) $request->input('mac', '');
        $config = $this->getZaloPayConfig();
        $expectedMac = hash_hmac('sha256', $rawData, $config['key2']);

        if ($rawData === '' || $reqMac === '' || !hash_equals($expectedMac, $reqMac)) {
            return response()->json(['return_code' => -1, 'return_message' => 'mac not equal']);
        }

        $payload = json_decode($rawData, true);
        $appTransId = (string) ($payload['app_trans_id'] ?? '');
        $payment = $appTransId !== '' ? Payment::where('transaction_code', $appTransId)->first() : null;

        if (!$payment) {
            return response()->json(['return_code' => 2, 'return_message' => 'payment not found']);
        }

        if ((int) ($payload['amount'] ?? 0) !== (int) round((float) $payment->amount)) {
            return response()->json(['return_code' => 2, 'return_message' => 'amount mismatch']);
        }

        // settleZaloPayPayment đã idempotent (chỉ xử lý khi còn 'pending')
        $this->settleZaloPayPayment($payment, true, 'Xác nhận thanh toán ZaloPay qua webhook (' . $appTransId . ')');

        return response()->json(['return_code' => 1, 'return_message' => 'success']);
    }

    /**
     * Redirect từ cổng ZaloPay về website (trường hợp mở link order_url trên điện thoại).
     */
    public function zalopayCallback(Request $request)
    {
        $appTransId = (string) $request->query('apptransid', '');
        if ($appTransId === '') {
            return redirect('/cart')->with('error', 'Không tìm thấy mã giao dịch ZaloPay.');
        }

        $payment = Payment::where('transaction_code', $appTransId)->first();
        if (!$payment) {
            return redirect('/cart')->with('error', 'Không tìm thấy giao dịch tương ứng trong hệ thống.');
        }

        if ($payment->payment_status === 'pending') {
            $remote = $this->queryZaloPayStatus($appTransId);
            if ($remote === 'paid') {
                $this->settleZaloPayPayment($payment, true, 'Xác nhận thanh toán ZaloPay Sandbox thành công');
                $this->finalizeBrowserSession($appTransId);
            } elseif ($remote === 'failed') {
                $this->settleZaloPayPayment($payment, false, 'Giao dịch ZaloPay Sandbox thất bại');
            }
            // 'pending' / 'error': GIỮ NGUYÊN trạng thái chờ, không huỷ đơn
        } elseif ($payment->payment_status === 'paid') {
            $this->finalizeBrowserSession($appTransId);
        }

        return redirect()->route('order.success', ['order' => $payment->order_id]);
    }

    /**
     * Khách bấm "Áp dụng" mã giảm giá ở trang thanh toán -> kiểm tra bằng bảng coupons.
     */
    public function applyCoupon(Request $request, CartController $cartController)
    {
        $data = $request->validate([
            'promo_code' => ['required', 'string', 'max:50'],
        ]);

        $items = $this->resolveCheckoutItems($cartController);
        $subtotal = (float) $items->sum(fn($i) => (float) $i['price'] * (int) $i['qty']);

        $coupon = Coupon::findByCode($data['promo_code']);
        if (!$coupon || $subtotal <= 0) {
            return response()->json(['valid' => false, 'discount' => 0, 'message' => 'Mã giảm giá không tồn tại.']);
        }

        [$ok, $discount, $message] = $coupon->evaluate($subtotal);

        return response()->json([
            'valid' => $ok,
            'discount' => $ok ? $discount : 0,
            'code' => $coupon->code,
            'message' => $message,
        ]);
    }

    public function success(Order $order)
    {
        // Chỉ chủ đơn hoặc admin được xem (tránh đoán mã đơn để xem đơn người khác)
        abort_unless(
            Auth::check() && ((int) $order->user_id === (int) Auth::id() || Auth::user()->role === 'admin'),
            403
        );

        $order->load(['items.product']);
        $payment = Payment::where('order_id', $order->id)->first();

        return view('storefront.order-success', [
            'order' => $order,
            'payment' => $payment,
        ]);
    }
}
