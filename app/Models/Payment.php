<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model {
    protected $table = 'payments';
    protected $fillable = ['order_id', 'amount', 'payment_method', 'payment_status', 'transaction_code', 'payment_date'];
}