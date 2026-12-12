<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Danh sách khách hàng + thống kê mua hàng (lấy từ bảng orders).
 * Chỉ xem: tổng đơn (không tính đơn huỷ), tổng chi tiêu (chỉ tính đơn hoàn thành), 5 đơn gần nhất.
 */
class AdminCustomerController extends Controller
{
    public function index()
    {
        $customers = User::where('role', 'customer')->orderByDesc('id')->limit(1000)->get();
        $ids = $customers->pluck('id');

        $stats = Order::select(
            'user_id',
            DB::raw("SUM(CASE WHEN status <> 'cancelled' THEN 1 ELSE 0 END) AS orders_count"),
            DB::raw("SUM(CASE WHEN status = 'completed' THEN total_amount ELSE 0 END) AS spent"),
            DB::raw('MAX(order_date) AS last_order')
        )->whereIn('user_id', $ids)->groupBy('user_id')->get()->keyBy('user_id');

        $recent = Order::whereIn('user_id', $ids)
            ->orderByDesc('order_date')->orderByDesc('id')
            ->get(['id', 'user_id', 'order_date', 'total_amount', 'status'])
            ->groupBy('user_id');

        $money = fn ($v) => number_format((float) $v, 0, ',', '.') . 'đ';

        $data = $customers->map(function (User $u) use ($stats, $recent, $money) {
            $s = $stats->get($u->id);
            $spent = (float) ($s->spent ?? 0);

            return [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'phone' => $u->phone ?: 'Chưa cập nhật',
                'address' => $u->address ?: 'Chưa cập nhật',
                'registeredAt' => Carbon::parse($u->created_at)->format('d/m/Y'),
                'loginType' => $u->google_id ? 'Google' : 'Email',
                'totalOrders' => (int) ($s->orders_count ?? 0),
                'totalSpent' => $money($spent),
                'spentRaw' => $spent,
                'lastOrder' => !empty($s?->last_order) ? Carbon::parse($s->last_order)->format('d/m/Y') : null,
                'recentOrders' => ($recent->get($u->id) ?? collect())->take(5)->map(fn ($o) => [
                    'code' => '#DH-' . $o->id,
                    'date' => Carbon::parse($o->order_date)->format('d/m/Y'),
                    'total' => $money($o->total_amount),
                    'status' => $o->status,
                    'statusLabel' => OrderController::STATUS_LABELS[$o->status] ?? $o->status,
                ])->values()->all(),
            ];
        })->values();

        return view('admin.customers', [
            'customerData' => $data->all(),
            'summary' => [
                'total' => $data->count(),
                'buyers' => $data->where('totalOrders', '>', 0)->count(),
                'revenue' => $money($data->sum('spentRaw')),
            ],
        ]);
    }
}
