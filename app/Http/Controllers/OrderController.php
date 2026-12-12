<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Quản lý đơn hàng cho admin.
 * Mọi thay đổi trạng thái đều đi qua applyStatus() để luôn nhất quán:
 * hoàn kho khi huỷ, thu tiền COD khi giao xong, ghi lịch sử, chặn chuyển trạng thái sai quy trình.
 */
class OrderController extends Controller
{
    public const STATUS_LABELS = [
        'pending' => 'Chờ xác nhận',
        'confirmed' => 'Đã xác nhận',
        'shipping' => 'Đang giao hàng',
        'completed' => 'Hoàn thành',
        'cancelled' => 'Đã huỷ',
    ];

    /** Quy trình hợp lệ: trạng thái hiện tại => các trạng thái được phép chuyển tới. */
    public const TRANSITIONS = [
        'pending' => ['confirmed', 'shipping', 'cancelled'],
        'confirmed' => ['shipping', 'cancelled'],
        'shipping' => ['completed', 'cancelled'],
        'completed' => [],
        'cancelled' => [],
    ];

    public function index()
    {
        $orders = Order::with(['user:id,name,email,phone', 'payment', 'items.product', 'statusHistory'])
            ->orderByDesc('order_date')
            ->orderByDesc('id')
            ->limit(500)
            ->get();

        $counts = array_fill_keys(array_keys(self::STATUS_LABELS), 0);
        foreach (Order::select('status', DB::raw('COUNT(*) as total'))->groupBy('status')->pluck('total', 'status') as $status => $total) {
            $counts[$status] = (int) $total;
        }
        $counts['all'] = array_sum($counts);

        return view('admin.orders', [
            'orderData' => $orders->map(fn (Order $o) => $this->present($o))->values()->all(),
            'counts' => $counts,
        ]);
    }

    /** Cập nhật trạng thái 1 đơn. */
    public function updateStatus(Request $request)
    {
        $data = $request->validate([
            'order_id' => 'required|exists:orders,id',
            'status' => 'required|in:' . implode(',', array_keys(self::STATUS_LABELS)),
        ]);

        [$ok, $message] = $this->applyStatus(Order::findOrFail($data['order_id']), $data['status'], Auth::id());

        return back()->with($ok ? 'success' : 'error', $message);
    }

    /** Cập nhật trạng thái hàng loạt cho các đơn được tích chọn; đơn không hợp lệ bị bỏ qua và báo lý do. */
    public function bulkUpdate(Request $request)
    {
        $data = $request->validate([
            'order_ids' => 'required',
            'status' => 'required|in:' . implode(',', array_keys(self::STATUS_LABELS)),
        ]);

        $raw = is_array($data['order_ids']) ? $data['order_ids'] : explode(',', (string) $data['order_ids']);
        $ids = collect($raw)->map(fn ($v) => (int) $v)->filter()->unique()->take(200)->values();

        if ($ids->isEmpty()) {
            return back()->with('error', 'Chưa chọn đơn hàng nào.');
        }

        $done = 0;
        $errors = [];
        foreach (Order::whereIn('id', $ids)->orderBy('id')->get() as $order) {
            [$ok, $message] = $this->applyStatus($order, $data['status'], Auth::id());
            $ok ? $done++ : $errors[] = $message;
        }

        $response = back();
        if ($done > 0) {
            $response->with('success', "Đã chuyển {$done} đơn hàng sang trạng thái «" . self::STATUS_LABELS[$data['status']] . '».');
        }
        if ($errors) {
            $response->with('error', count($errors) . ' đơn không thể cập nhật: ' . implode(' | ', array_slice($errors, 0, 3)) . (count($errors) > 3 ? ' ...' : ''));
        }

        return $response;
    }

    /** Admin xác nhận đã nhận tiền (chuyển khoản ngân hàng / thu tiền thủ công). */
    public function confirmPayment(Request $request)
    {
        $data = $request->validate(['order_id' => 'required|exists:orders,id']);

        $result = DB::transaction(function () use ($data) {
            $order = Order::with('payment')->lockForUpdate()->findOrFail($data['order_id']);
            $payment = $order->payment;

            if (!$payment) {
                return [false, 'Đơn hàng này chưa có giao dịch thanh toán.'];
            }
            if ($order->status === 'cancelled') {
                return [false, 'Đơn hàng đã huỷ, không thể xác nhận thanh toán.'];
            }
            if ($payment->payment_status === 'paid') {
                return [false, 'Đơn hàng này đã được xác nhận thanh toán trước đó.'];
            }

            $payment->markPaid('Quản trị viên xác nhận đã nhận tiền (' . $payment->method_label . ')');
            if ($order->status === 'pending') {
                $order->changeStatus('confirmed', 'Đã xác nhận nhận tiền', Auth::id());
            }

            return [true, "Đã xác nhận thanh toán cho đơn #DH-{$order->id}."];
        });

        return back()->with($result[0] ? 'success' : 'error', $result[1]);
    }

    /**
     * Đổi trạng thái đơn theo đúng quy trình.
     *
     * @return array{0: bool, 1: string} [thành công?, thông báo]
     */
    public function applyStatus(Order $order, string $newStatus, ?int $adminId = null): array
    {
        return DB::transaction(function () use ($order, $newStatus, $adminId) {
            $locked = Order::with('payment')->lockForUpdate()->find($order->id);
            if (!$locked) {
                return [false, 'Đơn hàng không tồn tại.'];
            }

            $code = '#DH-' . $locked->id;
            $old = $locked->status;

            if ($old === $newStatus) {
                return [false, "Đơn {$code} đã ở trạng thái «" . self::STATUS_LABELS[$old] . '».'];
            }
            if (!in_array($newStatus, self::TRANSITIONS[$old] ?? [], true)) {
                return [false, "Đơn {$code} không thể chuyển từ «" . (self::STATUS_LABELS[$old] ?? $old) . '» sang «' . self::STATUS_LABELS[$newStatus] . '».'];
            }

            $payment = $locked->payment;
            $method = $payment?->payment_method ?? 'COD';

            // Đơn trả trước (chuyển khoản/ví) phải được xác nhận đã thanh toán mới được giao
            if (in_array($newStatus, ['shipping', 'completed'], true) && $method !== 'COD' && $payment?->payment_status !== 'paid') {
                return [false, "Đơn {$code} ({$payment?->method_label}) chưa được xác nhận thanh toán nên chưa thể giao hàng."];
            }

            switch ($newStatus) {
                case 'cancelled':
                    $locked->cancel('Quản trị viên huỷ đơn hàng', $adminId); // hoàn kho + hoàn mã giảm giá + ghi lịch sử
                    if ($payment) {
                        if ($payment->payment_status === 'pending') {
                            $payment->markFailed('Đơn hàng bị huỷ');
                        } elseif ($payment->payment_status === 'paid') {
                            $payment->addNote('Đơn bị huỷ sau khi đã thanh toán - cần hoàn tiền cho khách');
                        }
                    }
                    break;

                case 'completed':
                    $locked->changeStatus('completed', 'Giao hàng thành công', $adminId);
                    if ($payment && $payment->payment_status === 'pending') {
                        $payment->markPaid('Đã thu tiền khi giao hàng (' . $payment->method_label . ')');
                    }
                    break;

                case 'shipping':
                    $locked->changeStatus('shipping', 'Đơn hàng đã được duyệt và giao cho đơn vị vận chuyển', $adminId);
                    break;

                case 'confirmed':
                    $locked->changeStatus('confirmed', 'Cửa hàng xác nhận đơn hàng', $adminId);
                    break;
            }

            return [true, "Đơn {$code} đã chuyển sang «" . self::STATUS_LABELS[$newStatus] . '».'];
        });
    }

    /** Dữ liệu 1 đơn hàng cho giao diện (Alpine) - toàn bộ xử lý nằm ở controller. */
    private function present(Order $o): array
    {
        $payment = $o->payment;
        $date = Carbon::parse($o->order_date ?? $o->created_at);
        $subtotal = (float) $o->subtotal > 0 ? (float) $o->subtotal : max(0, (float) $o->total_amount - (float) $o->shipping_fee + (float) $o->discount_amount);
        $money = fn ($v) => number_format((float) $v, 0, ',', '.') . 'đ';

        return [
            'id' => $o->id,
            'code' => '#DH-' . $o->id,
            'date' => $date->format('d/m/Y H:i'),
            'customerName' => $o->receiver_name ?: ($o->user->name ?? 'Khách vãng lai'),
            'customerPhone' => $o->receiver_phone ?: ($o->user->phone ?? 'N/A'),
            'account' => $o->user ? ($o->user->name . ' (' . $o->user->email . ')') : '',
            'address' => $o->shipping_address ?: 'N/A',
            'note' => $o->note ?? '',
            'paymentMethod' => $payment?->method_label ?? 'Chưa xác định',
            'paymentMethodCode' => $payment?->payment_method ?? 'COD',
            'paymentStatus' => $payment?->payment_status ?? 'pending',
            'paymentStatusLabel' => $payment?->status_label ?? 'Chưa có giao dịch',
            'transactionCode' => $payment?->transaction_code,
            'subtotal' => $money($subtotal),
            'shippingFee' => $money($o->shipping_fee),
            'discount' => (float) $o->discount_amount > 0 ? '-' . $money($o->discount_amount) : null,
            'couponCode' => $o->coupon_code,
            'total' => $money($o->total_amount),
            'totalRaw' => (float) $o->total_amount,
            'status' => $o->status,
            'items' => $o->items->map(fn ($item) => [
                'name' => $item->product_name ?: ($item->product->name ?? 'Sản phẩm đã bị xoá'),
                'variant' => ($item->color || $item->size) ? trim(($item->color ?? '') . ' / ' . ($item->size ?? ''), ' /') : 'Mặc định',
                'qty' => (int) $item->quantity,
                'price' => $money($item->price),
                'img' => $item->product ? $item->product->image_url : asset('images/default-product.png'),
            ])->values()->all(),
            'history' => $o->statusHistory->map(fn ($h) => [
                'label' => self::STATUS_LABELS[$h->new_status] ?? $h->new_status,
                'note' => $h->note,
                'time' => Carbon::parse($h->created_at)->format('d/m H:i'),
            ])->values()->all(),
        ];
    }
}
