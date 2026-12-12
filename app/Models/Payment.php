<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $table = 'payments';

    protected $fillable = ['order_id', 'amount', 'payment_method', 'payment_status', 'transaction_code', 'payment_date'];

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function history()
    {
        return $this->hasMany(PaymentHistory::class, 'payment_id');
    }

    public function invoice()
    {
        return $this->hasOne(Invoice::class, 'payment_id');
    }

    public const METHOD_LABELS = [
        'COD' => 'Thanh toán khi nhận hàng (COD)',
        'BANKING' => 'Chuyển khoản ngân hàng',
        'ZALOPAY' => 'Ví ZaloPay',
        'MOMO' => 'Ví MoMo',
    ];

    public const STATUS_LABELS = [
        'pending' => 'Chờ thanh toán',
        'paid' => 'Đã thanh toán',
        'failed' => 'Thất bại / đã huỷ',
    ];

    public function getMethodLabelAttribute(): string
    {
        return self::METHOD_LABELS[$this->payment_method] ?? (string) $this->payment_method;
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->payment_status] ?? (string) $this->payment_status;
    }

    /** Ghi nhận đã nhận tiền: cập nhật trạng thái + lịch sử + xuất hoá đơn (an toàn khi gọi lại). */
    public function markPaid(string $note): void
    {
        if ($this->payment_status === 'paid') {
            return;
        }

        $old = $this->payment_status;
        $this->forceFill(['payment_status' => 'paid', 'payment_date' => now()])->save();

        PaymentHistory::create([
            'payment_id' => $this->id,
            'old_status' => $old,
            'new_status' => 'paid',
            'note' => $note,
        ]);

        Invoice::updateOrCreate(
            ['payment_id' => $this->id],
            [
                'invoice_number' => 'INV' . str_pad((string) $this->id, 6, '0', STR_PAD_LEFT),
                'total_amount' => $this->amount,
            ]
        );
    }

    /** Ghi nhận giao dịch thất bại / bị huỷ (chỉ áp dụng khi đang chờ thanh toán). */
    public function markFailed(string $note): void
    {
        if ($this->payment_status !== 'pending') {
            return;
        }

        $this->forceFill(['payment_status' => 'failed'])->save();

        PaymentHistory::create([
            'payment_id' => $this->id,
            'old_status' => 'pending',
            'new_status' => 'failed',
            'note' => $note,
        ]);
    }

    /** Ghi chú vào lịch sử thanh toán mà không đổi trạng thái. */
    public function addNote(string $note): void
    {
        PaymentHistory::create([
            'payment_id' => $this->id,
            'old_status' => $this->payment_status,
            'new_status' => $this->payment_status,
            'note' => $note,
        ]);
    }
}
