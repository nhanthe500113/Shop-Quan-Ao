<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class PaymentHistory extends Model {
    protected $table = 'payment_history'; // Đúng tên bảng viết thường của bạn
    public $timestamps = false; // Bảng này của bạn không có cột updated_at mặc định của Laravel
    protected $fillable = ['payment_id', 'old_status', 'new_status', 'note'];
}