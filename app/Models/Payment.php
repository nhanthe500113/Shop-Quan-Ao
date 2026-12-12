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
}
