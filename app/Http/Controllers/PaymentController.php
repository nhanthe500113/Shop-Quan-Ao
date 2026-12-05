<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Auth;

use App\Models\Product;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PaymentHistory;
use App\Models\Invoice;

class PaymentController extends Controller
{
    private function getZaloPayConfig()
    {
        return [
            'app_id' => 2554,
            'key1' => "sdngKKJmqEMzvh5QQcdD2A9XBSKUNaYn",
            'key2' => "trMrHtvjo6myautxDUIAcYsVtaeQ8nhf",
            'endpoint_create' => "https://sb-openapi.zalopay.vn/v2/create",
            'endpoint_query' => "https://sb-openapi.zalopay.vn/v2/query"
        ];
    }

    public function processPayment(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'receiver_name' => 'required|max:100',
            'receiver_phone' => 'required|max:20',
            'shipping_address' => 'required'
        ]);

        $product = Product::findOrFail($request->product_id);
        
        $quantity = (int)$request->quantity;

        if($quantity < 1){
            return back()
                ->with('error',
                'Số lượng không hợp lệ');
        }

        if($quantity > $product->quantity){
            return back()
                ->with('error',
                'Sản phẩm không đủ tồn kho');
        }

        $amount = $product->price * $quantity;

        // Nếu chưa đăng nhập thì dùng user demo
        $userId = Auth::check()
            ? Auth::id()
            : 2;

        DB::beginTransaction();

        try {

            /*
            |--------------------------------------------------------------------------
            | Tạo Order
            |--------------------------------------------------------------------------
            */

            $order = Order::create([
                'user_id' => $userId,
                'receiver_name' => $request->receiver_name,
                'receiver_phone' => $request->receiver_phone,
                'shipping_address' => $request->shipping_address,
                'note' => $request->note,
                'total_amount' => $amount,
                'status' => 'pending'
            ]);

            /*
            |--------------------------------------------------------------------------
            | Tạo Order Item
            |--------------------------------------------------------------------------
            */

            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $product->id,
                'quantity' => $quantity,
                'price' => $product->price,
                'subtotal' => $product->price
            ]);

            /*
            |--------------------------------------------------------------------------
            | Tạo Payment
            |--------------------------------------------------------------------------
            */

            $payment = Payment::create([
                'order_id' => $order->id,
                'amount' => $amount,
                'payment_method' => 'ZALOPAY',
                'payment_status' => 'pending'
            ]);

            /*
            |--------------------------------------------------------------------------
            | Chuẩn bị dữ liệu ZaloPay
            |--------------------------------------------------------------------------
            */

            $config = $this->getZaloPayConfig();

            $app_time = round(microtime(true) * 1000);

            $app_trans_id =
                date("ymd") .
                "_" .
                $app_time .
                "_" .
                $payment->id;

            $payment->update([
                'transaction_code' => $app_trans_id
            ]);

            $embed_data = json_encode([
                'redirecturl' => route('payment.success')
            ]);

            $items = json_encode([
                [
                    'itemid' => (string)$product->id,
                    'itemname' => $product->name,
                    'itemprice' => $amount,
                    'itemquantity' => 1
                ]
            ]);

            $zaloPayOrder = [
                "app_id" => $config['app_id'],
                "app_trans_id" => $app_trans_id,
                "app_user" => "User_" . $userId,
                "app_time" => $app_time,
                "amount" => $amount,
                "item" => $items,
                "description" => "ShopQuanAo - " . $product->name,
                "embed_data" => $embed_data,
                "bank_code" => ""
            ];

            $dataStr =
                $zaloPayOrder["app_id"] . "|" .
                $zaloPayOrder["app_trans_id"] . "|" .
                $zaloPayOrder["app_user"] . "|" .
                $zaloPayOrder["amount"] . "|" .
                $zaloPayOrder["app_time"] . "|" .
                $zaloPayOrder["embed_data"] . "|" .
                $zaloPayOrder["item"];

            $zaloPayOrder["mac"] =
                hash_hmac(
                    "sha256",
                    $dataStr,
                    $config['key1']
                );

            DB::commit();

            $response = Http::asForm()->post(
                $config['endpoint_create'],
                $zaloPayOrder
            );

            $result = $response->json();

            if (
                isset($result['return_code']) &&
                $result['return_code'] == 1
            ) {
                return redirect()->away(
                    $result['order_url']
                );
            }

            return back()->with(
                'error',
                'Không thể tạo giao dịch ZaloPay'
            );

        } catch (\Exception $e) {

            DB::rollBack();

            return back()->with(
                'error',
                $e->getMessage()
            );
        }
    }

    public function paymentSuccess(Request $request)
    {
        $app_trans_id = $request->query('apptransid');

        if (!$app_trans_id) {
            return view('success', [
                'status' => 'error',
                'message' => 'Không tìm thấy mã giao dịch'
            ]);
        }

        $payment = Payment::where(
            'transaction_code',
            $app_trans_id
        )->first();

        if (!$payment) {

            return view('success', [
                'status' => 'error',
                'message' => 'Giao dịch không tồn tại'
            ]);
        }

        $config = $this->getZaloPayConfig();

        $dataStr =
            $config['app_id'] .
            "|" .
            $app_trans_id .
            "|" .
            $config['key1'];

        $mac = hash_hmac(
            "sha256",
            $dataStr,
            $config['key1']
        );

        $response = Http::asForm()->post(
            $config['endpoint_query'],
            [
                'app_id' => $config['app_id'],
                'app_trans_id' => $app_trans_id,
                'mac' => $mac
            ]
        );

        $result = $response->json();

        DB::beginTransaction();

        try {

            if (
                isset($result['return_code']) &&
                $result['return_code'] == 1
            ) {

                if ($payment->payment_status == 'pending') {

                    $payment->update([
                        'payment_status' => 'paid',
                        'payment_date' => now()
                    ]);

                    Order::where(
                        'id',
                        $payment->order_id
                    )->update([
                        'status' => 'confirmed'
                    ]);

                    PaymentHistory::create([
                        'payment_id' => $payment->id,
                        'old_status' => 'pending',
                        'new_status' => 'paid',
                        'note' => 'Thanh toán ZaloPay thành công'
                    ]);

                    Invoice::create([
                        'payment_id' => $payment->id,
                        'invoice_number' => 'INV' .
                            str_pad(
                                $payment->id,
                                6,
                                '0',
                                STR_PAD_LEFT
                            ),
                        'total_amount' => $payment->amount
                    ]);

                    $order = Order::with(
                        'items.product'
                    )->find($payment->order_id);

                    foreach ($order->items as $item) {

                        if ($item->product) {

                            $item->product->decrement(
                                'quantity',
                                $item->quantity
                            );
                        }
                    }
                }

                DB::commit();

                return view('success', [
                    'status' => 'success',
                    'message' => 'Thanh toán thành công',
                    'app_trans_id' => $app_trans_id
                ]);
            }

            if ($payment->payment_status == 'pending') {

                $payment->update([
                    'payment_status' => 'failed'
                ]);

                Order::where(
                    'id',
                    $payment->order_id
                )->update([
                    'status' => 'cancelled'
                ]);

                PaymentHistory::create([
                    'payment_id' => $payment->id,
                    'old_status' => 'pending',
                    'new_status' => 'failed',
                    'note' => 'Thanh toán thất bại'
                ]);
            }

            DB::commit();

            return view('success', [
                'status' => 'failed',
                'message' => 'Giao dịch thất bại',
                'app_trans_id' => $app_trans_id
            ]);

        } catch (\Exception $e) {

            DB::rollBack();

            return view('success', [
                'status' => 'error',
                'message' => $e->getMessage()
            ]);
        }
    }
}