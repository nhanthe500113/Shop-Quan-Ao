<?php

namespace Database\Seeders;

use App\Models\Coupon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class CouponSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now();

        $coupons = [
            // Mã dùng được ngay
            ['RC50', 'Giảm 50.000đ cho mọi đơn hàng', 'fixed', 50000, null, 0, null, 0, null, null, 'active'],
            ['WELCOME10', 'Giảm 10% (tối đa 50.000đ) cho đơn từ 200.000đ', 'percent', 10, 50000, 200000, null, 0, null, null, 'active'],
            ['GIAM30K', 'Giảm 30.000đ cho đơn từ 300.000đ', 'fixed', 30000, null, 300000, 100, 0, null, null, 'active'],
            ['FLASH12', 'Flash sale 12.12: giảm 12% (tối đa 100.000đ) cho đơn từ 500.000đ', 'percent', 12, 100000, 500000, 200, 0, $now->copy()->subDay(), $now->copy()->addDays(3), 'active'],

            // Mã để test các trường hợp báo lỗi
            ['HETHAN', 'Mã đã hết hạn (dùng để test)', 'fixed', 20000, null, 0, null, 0, $now->copy()->subDays(30), $now->copy()->subDays(5), 'active'],
            ['HETLUOT', 'Mã đã hết lượt dùng (dùng để test)', 'fixed', 20000, null, 0, 10, 10, null, null, 'active'],
            ['TAMDUNG', 'Mã đang tạm dừng (dùng để test)', 'percent', 15, 80000, 0, null, 0, null, null, 'inactive'],
            ['SAPDIENRA', 'Mã chưa tới ngày áp dụng (dùng để test)', 'percent', 20, 100000, 0, null, 0, $now->copy()->addDays(10), $now->copy()->addDays(20), 'active'],
        ];

        foreach ($coupons as [$code, $desc, $type, $value, $max, $min, $limit, $used, $start, $end, $status]) {
            Coupon::create([
                'code' => $code,
                'description' => $desc,
                'discount_type' => $type,
                'discount_value' => $value,
                'max_discount' => $max,
                'min_order_amount' => $min,
                'usage_limit' => $limit,
                'used_count' => $used,
                'start_date' => $start,
                'end_date' => $end,
                'status' => $status,
            ]);
        }
    }
}
