<?php

use App\Http\Controllers\SizeAdviceController;
use Illuminate\Support\Facades\Route;

/*
| Tư vấn chọn size theo chiều cao / cân nặng.
| Khách vãng lai dùng được. POST: lưu số đo (session, hoặc hồ sơ tài khoản nếu đã đăng nhập). GET: chỉ tính, không lưu.
| Nạp trong routes/web.php bằng:  require __DIR__ . '/size.php';
*/
Route::match(['get', 'post'], '/api/size-advice', [SizeAdviceController::class, 'recommend'])
    ->middleware('throttle:60,1')
    ->name('size.advice');
