<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Epic Fashion Store</title>

    <style>

        *{
            margin:0;
            padding:0;
            box-sizing:border-box;
        }

        body{
            font-family:'Segoe UI',sans-serif;
            background:#f4f6f9;
        }

        .header{
            background:white;
            padding:25px;
            text-align:center;
            box-shadow:0 2px 8px rgba(0,0,0,0.08);
        }

        .header h1{
            color:#2c3e50;
            margin-bottom:5px;
        }

        .header p{
            color:#777;
        }

        .wrapper{
            max-width:1400px;
            margin:25px auto;
            display:flex;
            gap:25px;
            padding:0 15px;
        }

        /* SIDEBAR */

        .sidebar{
            width:280px;
            background:white;
            border-radius:12px;
            padding:20px;
            box-shadow:0 3px 8px rgba(0,0,0,0.08);
            height:fit-content;
        }

        .sidebar h3{
            margin-bottom:15px;
            color:#333;
        }

        .sidebar h4{
            margin:15px 0 10px;
            color:#555;
        }

        .search-input{
            width:100%;
            padding:10px;
            border:1px solid #ccc;
            border-radius:8px;
        }

        .checkbox{
            display:block;
            margin-bottom:8px;
        }

        .filter-btn{
            width:100%;
            padding:12px;
            border:none;
            border-radius:8px;
            background:#007bff;
            color:white;
            margin-top:15px;
            cursor:pointer;
            font-weight:bold;
        }

        .filter-btn:hover{
            background:#0056b3;
        }

        .reset-btn{
            display:block;
            text-align:center;
            margin-top:10px;
            padding:10px;
            background:#6c757d;
            color:white;
            border-radius:8px;
            text-decoration:none;
        }

        /* CONTENT */

        .content{
            flex:1;
        }

        .container{
            display:grid;
            grid-template-columns:
                repeat(auto-fill,minmax(250px,1fr));
            gap:25px;
        }

        .product-card{
            background:white;
            border-radius:12px;
            overflow:hidden;
            box-shadow:0 4px 10px rgba(0,0,0,0.08);
            transition:.3s;
        }

        .product-card:hover{
            transform:translateY(-5px);
        }

        .product-image{
            height:250px;
            overflow:hidden;
            background:#eee;
        }

        .product-image img{
            width:100%;
            height:100%;
            object-fit:cover;
        }

        .product-info{
            padding:15px;
        }

        .product-category{
            font-size:13px;
            color:#666;
            margin-bottom:5px;
        }

        .product-name{
            font-size:18px;
            font-weight:bold;
            margin-bottom:8px;
            color:#333;
        }

        .product-sku{
            color:#888;
            font-size:12px;
            margin-bottom:10px;
        }

        .product-price{
            color:#e74c3c;
            font-size:22px;
            font-weight:bold;
            margin-bottom:10px;
        }

        .product-stock{
            color:#28a745;
            font-size:13px;
            margin-bottom:15px;
        }

        .btn-buy{
            width:100%;
            padding:12px;
            border:none;
            border-radius:8px;
            background:#28a745;
            color:white;
            cursor:pointer;
            font-weight:bold;
        }

        .btn-buy:hover{
            background:#218838;
        }

        .btn-disabled{
            width:100%;
            padding:12px;
            border:none;
            border-radius:8px;
            background:#999;
            color:white;
        }

        .badge-out{
            display:inline-block;
            padding:5px 10px;
            background:#dc3545;
            color:white;
            border-radius:6px;
            margin-bottom:10px;
            font-size:12px;
        }

        .pagination{
            margin-top:30px;
            display:flex;
            justify-content:center;
        }

        .empty{
            background:white;
            padding:30px;
            border-radius:10px;
            text-align:center;
        }

        @media(max-width:900px){

            .wrapper{
                flex-direction:column;
            }

            .sidebar{
                width:100%;
            }
        }

    </style>

</head>
<body>

<div class="header">

    <h1>🛍️ EPIC FASHION STORE</h1>

    <p>Mua sắm thời trang trực tuyến chất lượng cao</p>

</div>

<div class="wrapper">

    {{-- SIDEBAR --}}

    <div class="sidebar">

        <h3>Tìm kiếm sản phẩm</h3>

        <form method="GET" action="{{ url('/fastbuy') }}">

            <input
                type="text"
                name="keyword"
                class="search-input"
                placeholder="Nhập tên sản phẩm..."
                value="{{ request('keyword') }}">

            <h4>Danh mục</h4>

            @php

            $allCategories = [
                'Áo Thun',
                'Áo Sơ Mi',
                'Áo Khoác',
                'Quần Jeans',
                'Quần Short',
                'Túi Xách',
                'Giày',
                'Mũ & Nón',
                'Thắt Lưng',
                'Trang Sức'
            ];

            @endphp

            @foreach($allCategories as $cat)

                <label class="checkbox">

                    <input
                        type="checkbox"
                        name="categories[]"
                        value="{{ $cat }}"
                        {{ in_array($cat, request('categories', [])) ? 'checked' : '' }}>

                    {{ $cat }}

                </label>

            @endforeach

            <button class="filter-btn" type="submit">
                Áp dụng bộ lọc
            </button>

            <a href="{{ url('/fastbuy') }}"
               class="reset-btn">

                Xóa bộ lọc

            </a>

        </form>

    </div>

    {{-- CONTENT --}}

    <div class="content">

        @if($products->count())

            <div class="container">

                @foreach($products as $product)

                    <div class="product-card">

                        <div class="product-image">

                            <img
                                src="{{ asset('images/products/' . $product->image) }}"
                                alt="{{ $product->name }}"

                                onerror="
                                this.src='https://via.placeholder.com/400x400?text=No+Image';
                                ">

                        </div>

                        <div class="product-info">

                            <div class="product-category">
                                {{ $product->category->name ?? 'Chưa phân loại' }}
                            </div>

                            <div class="product-name">
                                {{ $product->name }}
                            </div>

                            <div class="product-sku">
                                SKU: {{ $product->sku }}
                            </div>

                            <div class="product-price">
                                {{ number_format($product->price) }} đ
                            </div>

                            @if($product->quantity > 0)

                                <div class="product-stock">
                                    Còn {{ $product->quantity }} sản phẩm
                                </div>

                                <form
                                    action="{{ route('checkout.show') }}"
                                    method="POST">

                                    @csrf

                                    <input
                                        type="hidden"
                                        name="product_id"
                                        value="{{ $product->id }}">

                                    <button
                                        type="submit"
                                        class="btn-buy">

                                        Mua ngay

                                    </button>

                                </form>

                            @else

                                <div class="badge-out">
                                    HẾT HÀNG
                                </div>

                                <button
                                    class="btn-disabled"
                                    disabled>

                                    Không khả dụng

                                </button>

                            @endif

                        </div>

                    </div>

                @endforeach

            </div>

            <div class="pagination">

                {{ $products->links() }}

            </div>

        @else

            <div class="empty">

                <h3>Không tìm thấy sản phẩm phù hợp</h3>

            </div>

        @endif

    </div>

</div>

</body>
</html>