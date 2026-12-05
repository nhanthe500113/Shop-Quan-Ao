<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Thanh toán đơn hàng</title>

    <style>

        body{
            font-family: Arial, sans-serif;
            background:#f4f6f9;
            margin:0;
            padding:30px;
        }

        .container{
            max-width:900px;
            margin:auto;
            background:white;
            border-radius:12px;
            padding:30px;
            box-shadow:0 4px 10px rgba(0,0,0,0.1);
        }

        h2{
            margin-top:0;
            color:#333;
        }

        .section{
            margin-bottom:30px;
        }

        .product-box{
            border:1px solid #ddd;
            border-radius:8px;
            padding:20px;
            background:#fafafa;
        }

        .product-name{
            font-size:22px;
            font-weight:bold;
        }

        .price{
            color:#e74c3c;
            font-size:20px;
            font-weight:bold;
        }

        .stock{
            color:#666;
        }

        .quantity-box{
            display:flex;
            align-items:center;
            gap:10px;
            margin-top:15px;
        }

        .quantity-box button{
            width:35px;
            height:35px;
            border:none;
            background:#007bff;
            color:white;
            cursor:pointer;
            border-radius:5px;
            font-size:18px;
        }

        .quantity-box input{
            width:70px;
            text-align:center;
            font-size:16px;
        }

        input[type=text],
        textarea{
            width:100%;
            padding:10px;
            margin-top:5px;
            margin-bottom:15px;
            border:1px solid #ccc;
            border-radius:5px;
        }

        textarea{
            height:100px;
        }

        .summary{
            background:#fff8e1;
            padding:15px;
            border-radius:8px;
            border:1px solid #f0d878;
        }

        .total{
            font-size:24px;
            color:red;
            font-weight:bold;
        }

        .btn-pay{
            width:100%;
            padding:15px;
            background:#28a745;
            color:white;
            border:none;
            font-size:18px;
            border-radius:8px;
            cursor:pointer;
        }

        .btn-pay:hover{
            background:#218838;
        }

    </style>

</head>
<body>

<div class="container">

    <h2>XÁC NHẬN ĐƠN HÀNG</h2>

    <form action="{{ route('payment.process') }}" method="POST">

        @csrf

        <input type="hidden"
               name="product_id"
               value="{{ $product->id }}">

        <input type="hidden"
               id="hidden_quantity"
               name="quantity"
               value="1">

        <!-- THÔNG TIN SẢN PHẨM -->

        <div class="section">

            <h3>Thông tin sản phẩm</h3>

            <div class="product-box">

                <div class="product-name">
                    {{ $product->name }}
                </div>

                <p>SKU: {{ $product->sku }}</p>

                <p class="price">
                    {{ number_format($product->price) }} đ
                </p>

                <p class="stock">
                    Còn lại:
                    {{ $product->quantity }}
                    sản phẩm
                </p>

                <div class="quantity-box">

                    <button type="button"
                            onclick="decreaseQty()">
                        -
                    </button>

                    <input type="number"
                           id="quantity"
                           value="1"
                           min="1"
                           max="{{ $product->quantity }}"
                           readonly>

                    <button type="button"
                            onclick="increaseQty()">
                        +
                    </button>

                </div>

            </div>

        </div>

        <!-- THÔNG TIN NHẬN HÀNG -->

        <div class="section">

            <h3>Thông tin nhận hàng</h3>

            <input type="text"
                   name="receiver_name"
                   placeholder="Họ và tên"
                   required>

            <input type="text"
                   name="receiver_phone"
                   placeholder="Số điện thoại"
                   required>

            <textarea
                name="shipping_address"
                placeholder="Địa chỉ nhận hàng"
                required></textarea>

            <textarea
                name="note"
                placeholder="Ghi chú giao hàng"></textarea>

        </div>

        <!-- THANH TOÁN -->

        <div class="section">

            <h3>Phương thức thanh toán</h3>

            <p>ZaloPay Sandbox</p>

        </div>

        <!-- TỔNG TIỀN -->

        <div class="summary">

            <p>Đơn giá:
                <strong>
                    {{ number_format($product->price) }} đ
                </strong>
            </p>

            <p>
                Số lượng:
                <strong id="showQty">1</strong>
            </p>

            <hr>

            <p>
                Tổng tiền:
            </p>

            <div class="total"
                 id="totalPrice">

                {{ number_format($product->price) }} đ

            </div>

        </div>

        <br>

        <button class="btn-pay"
                type="submit">

            Thanh toán bằng ZaloPay

        </button>

    </form>

</div>

<script>

let price = {{ $product->price }};
let stock = {{ $product->quantity }};

function updateTotal(){

    let qty =
        parseInt(
            document.getElementById('quantity').value
        );

    document.getElementById('showQty')
        .innerText = qty;

    document.getElementById('hidden_quantity')
        .value = qty;

    let total = qty * price;

    document.getElementById('totalPrice')
        .innerText =
        total.toLocaleString('vi-VN') + ' đ';
}

function increaseQty(){

    let qtyInput =
        document.getElementById('quantity');

    let qty =
        parseInt(qtyInput.value);

    if(qty < stock){

        qtyInput.value = qty + 1;

        updateTotal();
    }
    else{

        alert(
            'Số lượng vượt quá tồn kho'
        );
    }
}

function decreaseQty(){

    let qtyInput =
        document.getElementById('quantity');

    let qty =
        parseInt(qtyInput.value);

    if(qty > 1){

        qtyInput.value = qty - 1;

        updateTotal();
    }
}

</script>

</body>
</html>