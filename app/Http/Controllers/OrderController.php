<?php

namespace App\Http\Controllers;
use App\Models\Order;
use Illuminate\Http\Request;

class OrderController extends Controller{
// Hàm cập nhật trạng thái của 1 đơn hàng cụ thể
    public function updateStatus(Request $request) 
    {
        $request->validate([
            'order_id' => 'required|exists:orders,id',
            'status' => 'required|in:pending,shipping,completed,cancelled'
        ]);

        $order = Order::findOrFail($request->order_id);
        $order->status = $request->status;
        $order->save();

        return back()->with('success', 'Đã cập nhật trạng thái đơn hàng thành công!');
    }

    // Hàm xử lý duyệt giao hàng loạt cho các hộp kiểm (Checkbox) được tích chọn
    public function bulkUpdate(Request $request) 
    {
        $request->validate([
            'order_ids' => 'required',
            'status' => 'required|in:pending,shipping,completed,cancelled'
        ]);

        // Tách chuỗi ID "1,2,3" thành mảng [1, 2, 3]
        $ids = explode(',', $request->order_ids);
        
        Order::whereIn('id', $ids)->update(['status' => $request->status]);

        return back()->with('success', 'Đã cập nhật trạng thái hàng loạt thành công!');
    }
}
?>