<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\AdminProductController;
use App\Http\Controllers\Controller;
use App\Http\Controllers\OrderController;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        // 1. Doanh thu thuần (đơn đã hoàn thành) + % so với tháng trước
        $totalRevenue = (float) Order::where('status', 'completed')->sum('total_amount');

        $now = Carbon::now();
        $currentMonthRevenue = (float) Order::where('status', 'completed')
            ->whereBetween('order_date', [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()])
            ->sum('total_amount');

        $lastMonth = $now->copy()->subMonthNoOverflow();
        $lastMonthRevenue = (float) Order::where('status', 'completed')
            ->whereBetween('order_date', [$lastMonth->copy()->startOfMonth(), $lastMonth->copy()->endOfMonth()])
            ->sum('total_amount');

        $revenueGrowth = $lastMonthRevenue > 0 ? (($currentMonthRevenue - $lastMonthRevenue) / $lastMonthRevenue) * 100 : 0;

        // 2. Đơn hàng mới trong tuần (không tính đơn huỷ) + % so với tuần trước
        $newOrdersCount = Order::where('status', '<>', 'cancelled')
            ->whereBetween('order_date', [$now->copy()->startOfWeek(), $now->copy()->endOfWeek()])->count();
        $lastWeek = $now->copy()->subWeek();
        $lastWeekOrdersCount = Order::where('status', '<>', 'cancelled')
            ->whereBetween('order_date', [$lastWeek->copy()->startOfWeek(), $lastWeek->copy()->endOfWeek()])->count();
        $ordersGrowth = $lastWeekOrdersCount > 0 ? (($newOrdersCount - $lastWeekOrdersCount) / $lastWeekOrdersCount) * 100 : 0;

        // 3. Khách hàng đã đăng ký
        $totalCustomers = User::where('role', 'customer')->count();

        // 4. Cảnh báo kho: sản phẩm ĐANG BÁN mà sắp hết hoặc đã hết hàng
        $lowStockCount = Product::where('status', 'active')->where('quantity', '<=', AdminProductController::LOW_STOCK)->count();

        // 5. Đơn chờ xác nhận (mới nhất trước)
        $pendingOrders = Order::where('status', 'pending')
            ->orderByDesc('order_date')->orderByDesc('id')->take(6)->get()
            ->map(fn (Order $o) => [
                'id' => $o->id,
                'code' => '#DH-' . $o->id,
                'initials' => mb_strtoupper(mb_substr($o->receiver_name ?: 'KH', 0, 2)),
                'time_ago' => Carbon::parse($o->order_date ?? $o->created_at)->locale('vi')->diffForHumans(),
                'total' => number_format((float) $o->total_amount, 0, ',', '.') . 'đ',
            ])->all();

        $pendingCount = Order::where('status', 'pending')->count();

        return view('admin.dashboard', compact(
            'totalRevenue', 'revenueGrowth',
            'newOrdersCount', 'ordersGrowth',
            'totalCustomers', 'lowStockCount',
            'pendingOrders', 'pendingCount'
        ));
    }

    /** Dữ liệu biểu đồ doanh thu (đơn vị: triệu đồng). */
    public function getChartData(Request $request)
    {
        $range = $request->input('timeRange', 'week');
        [$start, $end] = $this->resolveRange($range, $request->input('startDate'), $request->input('endDate'));

        $labels = [];
        $data = [];
        $query = Order::where('status', 'completed')->whereBetween('order_date', [$start, $end]);
        $toMillion = fn ($v) => round((float) $v / 1000000, 3);

        if ($range === 'month') {
            $raw = (clone $query)->select(DB::raw('FLOOR((DAY(order_date) - 1) / 7) + 1 AS bucket'), DB::raw('SUM(total_amount) AS total'))
                ->groupBy('bucket')->pluck('total', 'bucket')->toArray();

            $weeks = (int) ceil($start->daysInMonth / 7); // tháng 29-31 ngày có 5 tuần
            for ($w = 1; $w <= $weeks; $w++) {
                $labels[] = 'Tuần ' . $w;
                $data[] = $toMillion($raw[$w] ?? 0);
            }
        } elseif ($range === 'year') {
            $raw = (clone $query)->select(DB::raw('MONTH(order_date) AS bucket'), DB::raw('SUM(total_amount) AS total'))
                ->groupBy('bucket')->pluck('total', 'bucket')->toArray();

            for ($m = 1; $m <= 12; $m++) {
                $labels[] = 'Th' . $m;
                $data[] = $toMillion($raw[$m] ?? 0);
            }
        } elseif ($range === 'custom') {
            $raw = (clone $query)->select(DB::raw('DATE(order_date) AS bucket'), DB::raw('SUM(total_amount) AS total'))
                ->groupBy('bucket')->pluck('total', 'bucket')->toArray();

            for ($d = $start->copy(); $d <= $end; $d->addDay()) {
                $labels[] = $d->format('d/m');
                $data[] = $toMillion($raw[$d->toDateString()] ?? 0);
            }
        } else { // week
            $raw = (clone $query)->select(DB::raw('DAYOFWEEK(order_date) AS bucket'), DB::raw('SUM(total_amount) AS total'))
                ->groupBy('bucket')->pluck('total', 'bucket')->toArray();

            // DAYOFWEEK: 1 = Chủ nhật, 2 = Thứ hai ... 7 = Thứ bảy
            foreach ([2 => 'T2', 3 => 'T3', 4 => 'T4', 5 => 'T5', 6 => 'T6', 7 => 'T7', 1 => 'CN'] as $key => $label) {
                $labels[] = $label;
                $data[] = $toMillion($raw[$key] ?? 0);
            }
        }

        return response()->json(['labels' => $labels, 'data' => $data]);
    }

    /** Xuất báo cáo doanh thu (CSV mở được bằng Excel) theo đúng khoảng thời gian đang chọn trên biểu đồ. */
    public function exportReport(Request $request)
    {
        $range = $request->input('timeRange', 'week');
        [$start, $end] = $this->resolveRange($range, $request->input('startDate'), $request->input('endDate'));

        $orders = Order::with('payment')
            ->where('status', 'completed')
            ->whereBetween('order_date', [$start, $end])
            ->orderBy('order_date')->get();

        $esc = fn ($v) => '"' . str_replace('"', '""', (string) $v) . '"';
        $lines = ["\xEF\xBB\xBF" . 'BÁO CÁO DOANH THU ' . $start->format('d/m/Y') . ' - ' . $end->format('d/m/Y')];
        $lines[] = implode(',', array_map($esc, ['Mã đơn', 'Ngày', 'Khách hàng', 'SĐT', 'Thanh toán', 'Tạm tính', 'Phí ship', 'Giảm giá', 'Mã giảm giá', 'Thành tiền']));

        foreach ($orders as $o) {
            $lines[] = implode(',', array_map($esc, [
                '#DH-' . $o->id,
                Carbon::parse($o->order_date)->format('d/m/Y H:i'),
                $o->receiver_name,
                $o->receiver_phone,
                $o->payment?->method_label ?? '',
                (int) $o->subtotal,
                (int) $o->shipping_fee,
                (int) $o->discount_amount,
                $o->coupon_code ?? '',
                (int) $o->total_amount,
            ]));
        }
        $lines[] = implode(',', array_map($esc, ['TỔNG', $orders->count() . ' đơn', '', '', '', '', '', '', '', (int) $orders->sum('total_amount')]));

        return response(implode("\r\n", $lines) . "\r\n", 200)
            ->header('Content-Type', 'text/csv; charset=utf-8')
            ->header('Content-Disposition', 'attachment; filename="bao-cao-doanh-thu-' . $start->format('Ymd') . '-' . $end->format('Ymd') . '.csv"');
    }

    /** Quy đổi lựa chọn thời gian thành [bắt đầu, kết thúc]. Khoảng tuỳ chọn tối đa 366 ngày. */
    private function resolveRange(string $range, ?string $startStr, ?string $endStr): array
    {
        $now = Carbon::now();

        return match ($range) {
            'month' => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
            'year' => [$now->copy()->startOfYear(), $now->copy()->endOfYear()],
            'custom' => $this->customRange($startStr, $endStr),
            default => [$now->copy()->startOfWeek(), $now->copy()->endOfWeek()],
        };
    }

    private function customRange(?string $startStr, ?string $endStr): array
    {
        try {
            $start = Carbon::parse($startStr ?: 'today')->startOfDay();
            $end = Carbon::parse($endStr ?: 'today')->endOfDay();
        } catch (\Throwable) {
            $start = Carbon::now()->startOfWeek();
            $end = Carbon::now()->endOfWeek();
        }

        if ($end->lt($start)) {
            [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
        }
        if ($start->diffInDays($end) > 366) {
            $end = $start->copy()->addDays(366)->endOfDay();
        }

        return [$start, $end];
    }
}
