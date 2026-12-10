<x-storefront.layout>
    @php
        $orderCode = isset($order)
            ? '#RC-' . str_pad((string) $order->id, 6, '0', STR_PAD_LEFT)
            : '#RC-889922';

        $orderDate = isset($order) && $order->order_date
            ? \Carbon\Carbon::parse($order->order_date)->format('d/m/Y H:i')
            : (isset($order) && $order->created_at ? $order->created_at->format('d/m/Y H:i') : '12/10/2023');

        $receiverName = $order->receiver_name ?? 'Bùi Thị Kiều Ngân';
        $receiverPhone = $order->receiver_phone ?? '0901234567';
        $shippingAddress = $order->shipping_address ?? '123 Nguyễn Văn Linh, P. Tân Bình, TP. HCM';
        $note = $order->note ?? '';
        $totalAmount = isset($order) ? (float) $order->total_amount : 1358000;

        $paymentMethodRaw = strtoupper((string) ($payment->payment_method ?? request('payment', 'COD')));
        $paymentStatusRaw = strtolower((string) ($payment->payment_status ?? 'pending'));
        $transactionCode = $payment->transaction_code ?? null;

        if ($paymentMethodRaw === 'ZALOPAY') {
            $paymentLabel = $paymentStatusRaw === 'paid'
                ? 'Thanh toán ZaloPay (Đã thanh toán)'
                : 'Thanh toán ZaloPay (Chờ xác nhận)';
            $paymentColorClass = 'text-[#0068FF]';
        } else {
            $paymentLabel = $paymentStatusRaw === 'paid'
                ? 'Thanh toán nhận hàng (COD - Đã thanh toán)'
                : 'Thanh toán nhận hàng (COD)';
            $paymentColorClass = 'text-slate-800';
        }

        $orderItems = isset($order) ? $order->items : collect();
    @endphp

    <div class="max-w-2xl mx-auto px-4 flex flex-col items-center justify-center min-h-[calc(100vh-100px)] py-6">

        <div class="relative w-16 h-16 mb-4">
            <div class="absolute inset-0 bg-emerald-100 rounded-full animate-ping opacity-70"></div>
            <div class="relative w-full h-full bg-emerald-500 text-white rounded-full flex items-center justify-center shadow-md shadow-emerald-500/30">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path>
                </svg>
            </div>
        </div>

        <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight mb-1.5">Đặt Hàng Thành Công!</h1>
        <p class="text-xs font-semibold text-slate-500 mb-5 max-w-md text-center">
            Cảm ơn bạn đã tin tưởng <span class="font-bold text-[#C1121F]">RedCherry</span>. Đơn hàng đang được hệ thống xử lý.
        </p>

        <div class="w-full bg-white rounded-2xl p-4 sm:p-5 shadow-sm border border-slate-100 text-left mb-6">

            <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-4">
                <div>
                    <p class="text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-0.5">Mã đơn hàng</p>
                    <p class="text-base font-black text-[#C1121F]">{{ $orderCode }}</p>
                    @if ($transactionCode)
                        <p class="text-[10px] font-semibold text-slate-400 mt-0.5">Mã GD: <span class="font-bold text-slate-600">{{ $transactionCode }}</span></p>
                    @endif
                </div>
                <div class="text-right">
                    <p class="text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-0.5">Ngày đặt</p>
                    <p class="text-xs font-bold text-slate-800">{{ $orderDate }}</p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-6 text-xs">

                <div class="space-y-4">
                    <div>
                        <p class="text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1">Thông tin nhận hàng</p>
                        <p class="font-black text-slate-800 text-[13px]">{{ $receiverName }}</p>
                        <p class="font-semibold text-slate-500 mt-0.5">{{ $receiverPhone }}</p>
                        <p class="font-semibold text-slate-500 mt-0.5">{{ $shippingAddress }}</p>
                    </div>

                    <div>
                        <p class="text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1">Ghi chú đơn hàng</p>
                        <p class="font-semibold text-slate-500 italic bg-slate-50 p-2 rounded-lg border border-slate-100">
                            "{{ $note !== '' ? $note : 'Không có ghi chú' }}"
                        </p>
                    </div>
                </div>

                <div class="space-y-4 sm:text-right">
                    <div>
                        <p class="text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1">Phương thức thanh toán</p>
                        <p class="font-black text-[13px] {{ $paymentColorClass }}">
                            {{ $paymentLabel }}
                        </p>
                    </div>
                    <div>
                        <p class="text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1">Tổng thanh toán</p>
                        <p class="text-lg font-black text-[#C1121F]">{{ number_format($totalAmount, 0, ',', '.') }}đ</p>
                    </div>
                </div>
            </div>

            @if ($orderItems->isNotEmpty())
                <div class="border-t border-slate-100 mt-4 pt-3">
                    <p class="text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-2">Sản phẩm đã đặt</p>
                    <div class="space-y-2">
                        @foreach ($orderItems as $item)
                            <div class="flex items-center justify-between text-xs bg-slate-50/70 px-3 py-2 rounded-xl border border-slate-100">
                                <div class="pr-2">
                                    <p class="font-bold text-slate-800 line-clamp-1">{{ $item->product->name ?? ('Sản phẩm #' . $item->product_id) }}</p>
                                    <p class="text-[10px] font-semibold text-slate-400">Số lượng: {{ $item->quantity }} × {{ number_format((float) $item->price, 0, ',', '.') }}đ</p>
                                </div>
                                <span class="font-black text-slate-800 shrink-0">{{ number_format((float) $item->subtotal, 0, ',', '.') }}đ</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <div class="flex flex-col sm:flex-row items-center justify-center gap-3 w-full">
            <a href="/products" class="w-full sm:w-auto bg-slate-900 text-white font-black text-[11px] px-8 py-3 rounded-xl hover:bg-black transition-colors shadow-sm uppercase tracking-wider text-center">
                Tiếp tục mua sắm
            </a>
            <a href="/profile" class="w-full sm:w-auto bg-white border border-slate-200 text-slate-700 font-bold text-[11px] px-8 py-3 rounded-xl hover:border-[#C1121F] hover:text-[#C1121F] transition-colors uppercase tracking-wider text-center">
                Lịch sử đơn hàng
            </a>
        </div>

    </div>
</x-storefront.layout>