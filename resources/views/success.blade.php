<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Kết quả thanh toán</title>
    <style>
        body { font-family: Arial, sans-serif; text-align: center; padding: 50px; background-color: #f4f6f9; }
        .box { padding: 30px; border-radius: 8px; display: inline-block; color: white; min-width: 350px; box-shadow: 0 4px 10px rgba(0,0,0,0.15); }
        .success { background-color: #28a745; }
        .failed { background-color: #dc3545; }
        .error { background-color: #343a40; }
        a { color: white; text-decoration: underline; font-weight: bold; }
    </style>
</head>
<body>
    @if($status == 'success')
        <div class="box success">
            <h2>🎉 THANH TOÁN THÀNH CÔNG!</h2>
            <p>{{ $message }}</p>
            <p>Mã giao dịch đối chiếu: <strong>{{ $app_trans_id }}</strong></p>
        </div>
    @elseif($status == 'failed')
        <div class="box failed">
            <h2>❌ GIAO DỊCH THẤT BẠI</h2>
            <p>{{ $message }}</p>
            <p>Mã giao dịch đối chiếu: <strong>{{ $app_trans_id }}</strong></p>
        </div>
    @else
        <div class="box error">
            <h2>⚠️ CÓ LỖI XẢY RA</h2>
            <p>{{ $message }}</p>
        </div>
    @endif
    <br><br>
    <a href="{{ url('/') }}" style="color: #007bff;">Quay lại trang chủ mua sắm</a>
</body>
</html>