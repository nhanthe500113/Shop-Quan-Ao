<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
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
        // 1. Tính doanh thu thuần (Đơn hàng đã hoàn thành)
        $totalRevenue = Order::where('status', 'completed')->sum('total_amount');

        // Tính % tăng trưởng so với tháng trước
        $currentMonthRevenue = Order::where('status', 'completed')
            ->whereMonth('order_date', Carbon::now()->month)
            ->whereYear('order_date', Carbon::now()->year)
            ->sum('total_amount');

        $lastMonthRevenue = Order::where('status', 'completed')
            ->whereMonth('order_date', Carbon::now()->subMonth()->month)
            ->whereYear('order_date', Carbon::now()->subMonth()->year)
            ->sum('total_amount');

        $revenueGrowth = 0;
        if ($lastMonthRevenue > 0) {
            $revenueGrowth = (($currentMonthRevenue - $lastMonthRevenue) / $lastMonthRevenue) * 100;
        }

        // 2. Tính số đơn hàng mới trong tuần này
        $newOrdersCount = Order::whereBetween('order_date', [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()])->count();
        
        $lastWeekOrdersCount = Order::whereBetween('order_date', [Carbon::now()->subWeek()->startOfWeek(), Carbon::now()->subWeek()->endOfWeek()])->count();
        $ordersGrowth = 0;
        if ($lastWeekOrdersCount > 0) {
            $ordersGrowth = (($newOrdersCount - $lastWeekOrdersCount) / $lastWeekOrdersCount) * 100;
        }

        // 3. Tổng số khách hàng đăng ký
        $totalCustomers = User::where('role', 'customer')->count();

        // 4. Cảnh báo kho (Sản phẩm có số lượng thấp, ví dụ dưới 10)
        $lowStockCount = Product::where('quantity', '<=', 10)->count();

        // 5. Danh sách đơn hàng chờ xử lý (Mới nhất lên đầu)
        $pendingOrders = Order::where('status', 'pending')
            ->orderBy('created_at', 'desc')
            ->take(6)
            ->get();

        return view('admin.dashboard', compact(
            'totalRevenue', 'revenueGrowth', 
            'newOrdersCount', 'ordersGrowth', 
            'totalCustomers', 'lowStockCount', 
            'pendingOrders'
        ));
    }

    public function getChartData(Request $request)
    {
        $range = $request->input('timeRange', 'week');
        $startDateStr = $request->input('startDate');
        $endDateStr = $request->input('endDate');

        $labels = [];
        $data = [];

        // Khởi tạo query lấy doanh thu theo nhóm ngày từ các đơn hàng hoàn thành
        $query = Order::where('status', 'completed');

        if ($range === 'week') {
            $start = Carbon::now()->startOfWeek();
            $end = Carbon::now()->endOfWeek();

            $rawDatas = $query->whereBetween('order_date', [$start, $end])
                ->select(DB::raw('DAYOFWEEK(order_date) as day'), DB::raw('SUM(total_amount) as total'))
                ->groupBy('day')
                ->pluck('total', 'day')->toArray();

            // Mapping theo Thứ trong tuần của Việt Nam (2->7, Chủ Nhật)
            // DAYOFWEEK: 1 = Sunday, 2 = Monday, ..., 7 = Saturday
            $daysMap = [2 => 'T2', 3 => 'T3', 4 => 'T4', 5 => 'T5', 6 => 'T6', 7 => 'T7', 1 => 'CN'];
            foreach ($daysMap as $key => $label) {
                $labels[] = $label;
                // Chia 1,000,000 vì Client format nhân lại với 1M
                $data[] = isset($rawDatas[$key]) ? (float)$rawDatas[$key] / 1000000 : 0;
            }

        } elseif ($range === 'month') {
            $start = Carbon::now()->startOfMonth();
            $end = Carbon::now()->endOfMonth();

            $rawDatas = $query->whereBetween('order_date', [$start, $end])
                ->select(DB::raw('FLOOR((DAY(order_date) - 1) / 7) + 1 as week'), DB::raw('SUM(total_amount) as total'))
                ->groupBy('week')
                ->pluck('total', 'week')->toArray();

            for ($w = 1; $w <= 4; $w++) {
                $labels[] = "Tuần " . $w;
                $data[] = isset($rawDatas[$w]) ? (float)$rawDatas[$w] / 1000000 : 0;
            }

        } elseif ($range === 'year') {
            $start = Carbon::now()->startOfYear();
            $end = Carbon::now()->endOfYear();

            $rawDatas = $query->whereBetween('order_date', [$start, $end])
                ->select(DB::raw('MONTH(order_date) as month'), DB::raw('SUM(total_amount) as total'))
                ->groupBy('month')
                ->pluck('total', 'month')->toArray();

            for ($m = 1; $m <= 12; $m++) {
                $labels[] = "Th" . $m;
                $data[] = isset($rawDatas[$m]) ? (float)$rawDatas[$m] / 1000000 : 0;
            }

        } elseif ($range === 'custom' && $startDateStr && $endDateStr) {
            $start = Carbon::parse($startDateStr)->startOfDay();
            $end = Carbon::parse($endDateStr)->endOfDay();

            $rawDatas = $query->whereBetween('order_date', [$start, $end])
                ->select(DB::raw('DATE_FORMAT(order_date, "%d/%m") as date'), DB::raw('SUM(total_amount) as total'))
                ->groupBy('date')
                ->pluck('total', 'date')->toArray();

            // Tạo danh sách tất cả các ngày trong khoảng để tránh bị thiếu ngày không có doanh thu
            $current = $start->copy();
            while ($current <= $end) {
                $formattedDate = $current->format('d/m');
                $labels[] = $formattedDate;
                $data[] = isset($rawDatas[$formattedDate]) ? (float)$rawDatas[$formattedDate] / 1000000 : 0;
                $current->addDay();
            }
        }

        return response()->json([
            'labels' => $labels,
            'data' => $data
        ]);
    }
}