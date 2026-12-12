<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    protected $table = 'coupons';

    protected $fillable = [
        'code',
        'description',
        'discount_type',
        'discount_value',
        'max_discount',
        'min_order_amount',
        'usage_limit',
        'used_count',
        'start_date',
        'end_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'discount_value' => 'float',
            'max_discount' => 'float',
            'min_order_amount' => 'float',
            'usage_limit' => 'integer',
            'used_count' => 'integer',
            'start_date' => 'datetime',
            'end_date' => 'datetime',
        ];
    }

    public static function findByCode(?string $code): ?self
    {
        $code = strtoupper(trim((string) $code));

        return $code === '' ? null : static::where('code', $code)->first();
    }

    /**
     * Kiểm tra mã với giá trị hàng (chưa gồm phí ship) và tính số tiền giảm.
     *
     * @return array{0: bool, 1: float, 2: string}  [hợp lệ?, số tiền giảm, thông báo]
     */
    public function evaluate(float $subtotal): array
    {
        $now = now();

        if ($this->status !== 'active') {
            return [false, 0.0, 'Mã giảm giá không còn hiệu lực.'];
        }
        if ($this->start_date && $now->lt($this->start_date)) {
            return [false, 0.0, 'Mã giảm giá chưa đến thời gian áp dụng.'];
        }
        if ($this->end_date && $now->gt($this->end_date)) {
            return [false, 0.0, 'Mã giảm giá đã hết hạn.'];
        }
        if ($this->usage_limit !== null && $this->used_count >= $this->usage_limit) {
            return [false, 0.0, 'Mã giảm giá đã hết lượt sử dụng.'];
        }
        if ($subtotal < $this->min_order_amount) {
            return [false, 0.0, 'Đơn hàng cần tối thiểu ' . number_format($this->min_order_amount, 0, ',', '.') . 'đ để dùng mã này.'];
        }

        $discount = $this->discount_type === 'percent'
            ? floor($subtotal * $this->discount_value / 100)
            : $this->discount_value;

        if ($this->discount_type === 'percent' && $this->max_discount !== null) {
            $discount = min($discount, $this->max_discount);
        }

        $discount = min($discount, $subtotal);

        return [true, (float) $discount, 'Áp dụng mã giảm giá thành công.'];
    }

    /** running | upcoming | expired | exhausted | paused  (dùng để hiển thị ở trang quản trị) */
    public function getStateAttribute(): string
    {
        if ($this->status !== 'active') {
            return 'paused';
        }

        $now = now();

        if ($this->start_date && $now->lt($this->start_date)) {
            return 'upcoming';
        }
        if ($this->end_date && $now->gt($this->end_date)) {
            return 'expired';
        }
        if ($this->usage_limit !== null && $this->used_count >= $this->usage_limit) {
            return 'exhausted';
        }

        return 'running';
    }
}
