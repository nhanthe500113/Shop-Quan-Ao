<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'receiver_name',
        'receiver_phone',
        'shipping_address',
        'note',
        'order_date',
        'subtotal',
        'shipping_fee',
        'discount_amount',
        'coupon_code',
        'total_amount',
        'status',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class, 'order_id', 'id');
    }

    public function payment()
    {
        return $this->hasOne(Payment::class, 'order_id');
    }

    public function statusHistory()
    {
        return $this->hasMany(OrderStatusHistory::class, 'order_id')->orderBy('id');
    }

    /** Đổi trạng thái đơn và ghi lại lịch sử để khách/admin theo dõi. */
    public function changeStatus(string $newStatus, ?string $note = null, ?int $changedBy = null): void
    {
        $old = $this->status;
        if ($old === $newStatus) {
            return;
        }

        $this->forceFill(['status' => $newStatus])->save();

        OrderStatusHistory::create([
            'order_id' => $this->id,
            'old_status' => $old,
            'new_status' => $newStatus,
            'note' => $note,
            'changed_by' => $changedBy,
        ]);
    }

    /** Hoàn lại tồn kho (theo đúng biến thể đã mua) khi đơn bị huỷ / thanh toán thất bại. */
    public function restockItems(): void
    {
        foreach ($this->items()->get() as $item) {
            if ($item->variant_id && ($variant = ProductVariant::lockForUpdate()->find($item->variant_id))) {
                $variant->increment('quantity', (int) $item->quantity);
                $variant->product?->syncStockFromVariants();
            } elseif ($item->product_id && ($product = Product::lockForUpdate()->find($item->product_id))) {
                $product->increment('quantity', (int) $item->quantity);
            }
        }
    }

    /** Trả lại 1 lượt dùng mã giảm giá (nếu đơn có dùng). */
    public function releaseCoupon(): void
    {
        if ($this->coupon_code) {
            Coupon::where('code', $this->coupon_code)->where('used_count', '>', 0)->decrement('used_count');
        }
    }

    /**
     * Huỷ đơn một cách nhất quán: hoàn kho + hoàn lượt mã giảm giá + ghi lịch sử.
     * An toàn khi gọi nhiều lần (đơn đã huỷ thì bỏ qua).
     */
    public function cancel(?string $note = null, ?int $changedBy = null): void
    {
        DB::transaction(function () use ($note, $changedBy) {
            $locked = static::lockForUpdate()->find($this->id);
            if (!$locked || $locked->status === 'cancelled') {
                return;
            }

            $locked->restockItems();
            $locked->releaseCoupon();
            $locked->changeStatus('cancelled', $note, $changedBy);

            $this->status = 'cancelled';
        });
    }
}
