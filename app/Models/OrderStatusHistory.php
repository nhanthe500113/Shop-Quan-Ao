<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderStatusHistory extends Model
{
    protected $table = 'order_status_history';

    public $timestamps = false; // chỉ có created_at (DB tự điền)

    protected $fillable = ['order_id', 'old_status', 'new_status', 'note', 'changed_by', 'created_at'];

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id');
    }
}
