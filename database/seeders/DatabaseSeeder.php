<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now();

        // 1. Danh mục mặc định
        $fashionCategories = [
            ['name' => 'Áo Thun', 'description' => 'Áo thun cotton, áo thun basic, graphic tee'],
            ['name' => 'Áo Sơ Mi', 'description' => 'Áo sơ mi tay dài, tay ngắn, form rộng'],
            ['name' => 'Áo Polo', 'description' => 'Áo polo cá sấu, polo thể thao'],
            ['name' => 'Áo Khoác', 'description' => 'Áo khoác, jacket, hoodie, windbreaker'],
            ['name' => 'Quần Jeans', 'description' => 'Quần jean ống rộng, ống đứng, dáng ôm'],
            ['name' => 'Quần Short', 'description' => 'Quần short, quần cargo ngắn, quần thể thao'],
            ['name' => 'Quần Tây & Kaki', 'description' => 'Quần tây, quần kaki, quần chino'],
            ['name' => 'Váy & Đầm', 'description' => 'Đầm suông, chân váy xếp ly, chân váy jean'],
            ['name' => 'Túi Xách', 'description' => 'Túi đeo chéo, tote bag, balo, ví'],
            ['name' => 'Giày', 'description' => 'Sneaker, giày thể thao, giày lười, sandal'],
            ['name' => 'Mũ & Nón', 'description' => 'Nón lưỡi trai, mũ bucket, mũ len'],
            ['name' => 'Thắt Lưng', 'description' => 'Thắt lưng da, dây nịt vải'],
            ['name' => 'Trang Sức', 'description' => 'Vòng tay, dây chuyền, nhẫn, khuyên tai'],
        ];

        $categoriesByName = [];
        foreach ($fashionCategories as $cat) {
            $categoriesByName[$cat['name']] = Category::firstOrCreate(
                ['name' => $cat['name']],
                [
                    'description' => $cat['description'],
                    'status' => 'active',
                ]
            );
        }

        $catJacket = $categoriesByName['Áo Khoác'];
        $catShort  = $categoriesByName['Quần Short'];
        $catThun   = $categoriesByName['Áo Thun'];
        $catJeans  = $categoriesByName['Quần Jeans'];
        $catSoMi   = $categoriesByName['Áo Sơ Mi'];
        $catVay    = $categoriesByName['Váy & Đầm'];

        // 2. Thương hiệu (nếu bảng brands tồn tại)
        $brandIds = [];
        if (Schema::hasTable('brands')) {
            $brands = [
                ['name' => 'RedCherry', 'slug' => 'redcherry', 'description' => 'Local brand streetwear RedCherry'],
                ['name' => 'UrbanCore', 'slug' => 'urbancore', 'description' => 'Trang phục cơ bản dễ phối đồ'],
                ['name' => 'AtelierVN', 'slug' => 'ateliervn', 'description' => 'Thiết kế hiện đại, chỉn chu'],
            ];
            foreach ($brands as $b) {
                DB::table('brands')->updateOrInsert(
                    ['slug' => $b['slug']],
                    [
                        'name' => $b['name'],
                        'description' => $b['description'],
                        'status' => 'active',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]
                );
                $brandIds[$b['slug']] = DB::table('brands')->where('slug', $b['slug'])->value('id');
            }
        }

        // 3. Khuyến mãi đang hoạt động
        $promoId = null;
        if (Schema::hasTable('promotions')) {
            $promoId = DB::table('promotions')->where('name', 'Ưu Đãi Mùa Mới')->value('id');
            if (!$promoId) {
                $promoId = DB::table('promotions')->insertGetId([
                    'name' => 'Ưu Đãi Mùa Mới',
                    'discount_percent' => 15,
                    'start_date' => Carbon::today()->subDays(5)->toDateString(),
                    'end_date' => Carbon::today()->addDays(20)->toDateString(),
                    'status' => 'active',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // 4. Tài khoản mẫu
        $customer = User::updateOrCreate(
            ['email' => 'ngan.bui@example.com'],
            [
                'name' => 'Bùi Thị Kiều Ngân',
                'password' => Hash::make('123456'),
                'phone' => '0901234567',
                'address' => '123 Nguyễn Văn Linh, Phường 1, Quận Tân Bình, Hồ Chí Minh',
                'role' => 'customer',
            ]
        );

        $admin = User::updateOrCreate(
            ['email' => 'admin@redcherry.vn'],
            [
                'name' => 'Quản trị viên',
                'password' => Hash::make('123456'),
                'phone' => '0999999999',
                'address' => 'Trụ sở chính RedCherry',
                'role' => 'admin',
            ]
        );

        // 5. Sản phẩm mẫu (khớp tên ảnh trong public/images/products/)
        $productColumns = Schema::hasTable('products') ? Schema::getColumnListing('products') : [];
        $hasBrandCol = in_array('brand_id', $productColumns, true);
        $hasGenderCol = in_array('gender', $productColumns, true);
        $hasPromoCol = in_array('promotion_id', $productColumns, true);

        
        $productsSeed = [
            [
                'sku' => 'RC-POLO-001',
                'category_id' => $catJacket->id,
                'brand_id' => $brandIds['redcherry'] ?? null,
                'promotion_id' => $promoId,
                'gender' => 'unisex',
                'name' => 'Áo Jacket Leather Đen Premium',
                'description' => 'Chất liệu da PU phân tầng cao cấp, mang lại bề mặt lỳ sang trọng, chống thấm.',
                'image' => 'aothun.png',
                'price' => 899000,
                'quantity' => 145,
                'status' => 'active',
            ],
            [
                'sku' => 'RC-CARGO-002',
                'category_id' => $catShort->id,
                'brand_id' => $brandIds['redcherry'] ?? null,
                'promotion_id' => null,
                'gender' => 'male',
                'name' => 'Quần Cargo Túi Hộp',
                'description' => 'Quần túi hộp phong cách cá tính năng động.',
                'image' => 'aothun1.jpg',
                'price' => 459000,
                'quantity' => 20,
                'status' => 'active',
            ],
            [
                'sku' => 'RC-TSHIRT-003',
                'category_id' => $catThun->id,
                'brand_id' => $brandIds['urbancore'] ?? null,
                'promotion_id' => null,
                'gender' => 'unisex',
                'name' => 'Áo Thun Trắng Basic',
                'description' => 'Áo thun cotton 100% thoáng mát.',
                'image' => 'aothun2.jpg',
                'price' => 180000,
                'quantity' => 100,
                'status' => 'active',
            ],
            [
                'sku' => 'RC-JEAN-004',
                'category_id' => $catJeans->id,
                'brand_id' => $brandIds['urbancore'] ?? null,
                'promotion_id' => null,
                'gender' => 'male',
                'name' => 'Quần Jean Ống Rộng',
                'description' => 'Quần jean chất denim cao cấp.',
                'image' => 'jean1.jpg',
                'price' => 350000,
                'quantity' => 0,
                'status' => 'inactive',
            ],
            [
                'sku' => 'RC-WIND-005',
                'category_id' => $catJacket->id,
                'brand_id' => $brandIds['ateliervn'] ?? null,
                'promotion_id' => $promoId,
                'gender' => 'unisex',
                'name' => 'Áo Khoác Windbreaker',
                'description' => 'Áo gió chống nước nhẹ, cản gió cực tốt.',
                'image' => 'khoac1.jpg',
                'price' => 650000,
                'quantity' => 12,
                'status' => 'active',
            ],
            [
                'sku' => 'RC-NU-006',
                'category_id' => $catVay->id,
                'brand_id' => $brandIds['ateliervn'] ?? null,
                'promotion_id' => null,
                'gender' => 'female',
                'name' => 'Đầm Suông Thanh Lịch RedCherry',
                'description' => 'Form suông nhẹ nhàng, dễ mặc đi làm hoặc dạo phố.',
                'image' => 'VayChuA.jng',
                'price' => 520000,
                'quantity' => 25,
                'status' => 'active',
            ],
            [
                'sku' => 'RC-NU-007',
                'category_id' => $catSoMi->id,
                'brand_id' => $brandIds['urbancore'] ?? null,
                'promotion_id' => null,
                'gender' => 'female',
                'name' => 'Áo Sơ Mi Nữ Form Rộng',
                'description' => 'Chất vải mềm mịn, ít nhăn, tôn dáng.',
                'image' => 'aothun2.jpg',
                'price' => 299000,
                'quantity' => 30,
                'status' => 'active',
            ],
        ];

        $productsBySku = [];
        foreach ($productsSeed as $i => $item) {
            $payload = [
                'category_id' => $item['category_id'],
                'name' => $item['name'],
                'description' => $item['description'],
                'image' => $item['image'],
                'price' => $item['price'],
                'quantity' => $item['quantity'],
                'status' => $item['status'],
                'created_at' => $now->copy()->subHours(5 - $i),
                'updated_at' => $now,
            ];

            if ($hasPromoCol) {
                $payload['promotion_id'] = $item['promotion_id'];
            }

            if ($hasBrandCol) {
                $payload['brand_id'] = $item['brand_id'];
            }

            if ($hasGenderCol) {
                $payload['gender'] = $item['gender'];
            }

            $product = Product::updateOrCreate(
                ['sku' => $item['sku']],
                $payload
            );
            $productsBySku[$item['sku']] = $product;
        }

        $p1 = $productsBySku['RC-POLO-001'];
        $p2 = $productsBySku['RC-CARGO-002'];
        $p3 = $productsBySku['RC-TSHIRT-003'];
        $p4 = $productsBySku['RC-JEAN-004'];
        $p5 = $productsBySku['RC-WIND-005'];
        $p6 = $productsBySku['RC-NU-006'];
        $p7 = $productsBySku['RC-NU-007'];

        // 6. Biến thể màu sắc & kích thước
        if (Schema::hasTable('product_variants')) {
            $colorMap = [
                'Đen' => 'BLK',
                'Trắng' => 'WHT',
                'Nâu Bò' => 'BRN',
            ];

            foreach ([$p1, $p2, $p3, $p5] as $prod) {
                foreach (['Đen', 'Trắng', 'Nâu Bò'] as $color) {
                    foreach (['S', 'M', 'L', 'XL'] as $size) {
                        $asciiColor = strtoupper(preg_replace('/[^A-Za-z]/', '', \Illuminate\Support\Str::ascii($color)));
                        $colorCode = $colorMap[$color] ?? (substr($asciiColor, 0, 3) ?: 'CLR');
                        $variantSku = $prod->sku . '-' . $colorCode . '-' . $size;

                        DB::table('product_variants')->updateOrInsert(
                            ['sku' => $variantSku],
                            [
                                'product_id' => $prod->id,
                                'color' => $color,
                                'size' => $size,
                                'price' => $prod->price,
                                'quantity' => 10,
                                'created_at' => $now,
                                'updated_at' => $now,
                            ]
                        );
                    }
                }
            }
        }

        // 7. Bộ sưu tập
        if (Schema::hasTable('collections') && Schema::hasTable('collection_products')) {
            $collectionId = DB::table('collections')->where('name', 'RedCherry Signature')->value('id');
            if (!$collectionId) {
                $collectionId = DB::table('collections')->insertGetId([
                    'name' => 'RedCherry Signature',
                    'description' => 'Bộ sưu tập nổi bật của RedCherry',
                    'image' => 'aothun.png',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
            foreach ([$p1->id, $p2->id, $p3->id, $p5->id] as $pid) {
                DB::table('collection_products')->updateOrInsert(
                    ['collection_id' => $collectionId, 'product_id' => $pid],
                    ['collection_id' => $collectionId, 'product_id' => $pid]
                );
            }
        }

        // 8. Wishlists mẫu cho Kiều Ngân
        if (method_exists($customer, 'wishlistProducts')) {
            $customer->wishlistProducts()->syncWithoutDetaching([$p1->id, $p2->id, $p3->id]);
        } elseif (Schema::hasTable('wishlists')) {
            foreach ([$p1->id, $p2->id, $p3->id] as $pid) {
                DB::table('wishlists')->updateOrInsert(
                    ['user_id' => $customer->id, 'product_id' => $pid],
                    ['user_id' => $customer->id, 'product_id' => $pid, 'created_at' => $now, 'updated_at' => $now]
                );
            }
        }

        // 9. Giỏ hàng mẫu cho Kiều Ngân
        if (Schema::hasTable('carts') && Schema::hasTable('cart_items')) {
            $cartId = DB::table('carts')->where('user_id', $customer->id)->value('id');
            if (!$cartId) {
                $cartId = DB::table('carts')->insertGetId([
                    'user_id' => $customer->id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
            DB::table('cart_items')->updateOrInsert(
                ['cart_id' => $cartId, 'product_id' => $p1->id],
                ['quantity' => 1]
            );
        }

        // 10. Đơn hàng mẫu + Payment + Invoice
        $ordersSeed = [
            [
                'id' => 889922,
                'order_date' => '2026-06-12 14:30:00',
                'total_amount' => 899000,
                'status' => 'pending',
                'payment_method' => 'COD',
                'payment_status' => 'pending',
                'invoice_number' => 'INV-889922',
                'items' => [['product' => $p1, 'quantity' => 1, 'price' => 899000]],
            ],
            [
                'id' => 552211,
                'order_date' => '2026-06-10 09:15:00',
                'total_amount' => 459000,
                'status' => 'shipping',
                'payment_method' => 'BANKING',
                'payment_status' => 'paid',
                'invoice_number' => 'INV-552211',
                'items' => [['product' => $p2, 'quantity' => 1, 'price' => 459000]],
            ],
            [
                'id' => 443322,
                'order_date' => '2026-06-05 18:20:00',
                'total_amount' => 360000,
                'status' => 'completed',
                'payment_method' => 'MOMO',
                'payment_status' => 'paid',
                'invoice_number' => 'INV-443322',
                'items' => [['product' => $p3, 'quantity' => 2, 'price' => 180000]],
            ],
            [
                'id' => 112233,
                'order_date' => '2026-06-01 10:00:00',
                'total_amount' => 650000,
                'status' => 'cancelled',
                'payment_method' => 'COD',
                'payment_status' => 'failed',
                'invoice_number' => 'INV-112233',
                'items' => [['product' => $p5, 'quantity' => 1, 'price' => 650000]],
            ],
        ];

        foreach ($ordersSeed as $ord) {
            $order = Order::updateOrCreate(
                ['id' => $ord['id']],
                [
                    'user_id' => $customer->id,
                    'receiver_name' => $customer->name,
                    'receiver_phone' => $customer->phone,
                    'order_date' => $ord['order_date'],
                    'shipping_address' => $customer->address,
                    'note' => 'Đơn mẫu khởi tạo từ seeder',
                    'total_amount' => $ord['total_amount'],
                    'status' => $ord['status'],
                ]
            );

            DB::table('order_items')->where('order_id', $order->id)->delete();
            foreach ($ord['items'] as $it) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $it['product']->id,
                    'quantity' => $it['quantity'],
                    'price' => $it['price'],
                    'subtotal' => $it['quantity'] * $it['price'],
                ]);
            }

            if (Schema::hasTable('payments')) {
                $paymentId = DB::table('payments')->where('order_id', $order->id)->value('id');
                if (!$paymentId) {
                    $paymentId = DB::table('payments')->insertGetId([
                        'order_id' => $order->id,
                        'amount' => $ord['total_amount'],
                        'payment_method' => $ord['payment_method'],
                        'payment_status' => $ord['payment_status'],
                        'transaction_code' => 'TXN-' . $ord['id'],
                        'payment_date' => $ord['payment_status'] === 'paid' ? $ord['order_date'] : null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);

                    if (Schema::hasTable('payment_history')) {
                        DB::table('payment_history')->insert([
                            'payment_id' => $paymentId,
                            'old_status' => null,
                            'new_status' => $ord['payment_status'],
                            'note' => 'Khởi tạo trạng thái thanh toán từ seeder',
                            'created_at' => $now,
                        ]);
                    }
                }

                if (Schema::hasTable('invoices')) {
                    DB::table('invoices')->updateOrInsert(
                        ['invoice_number' => $ord['invoice_number']],
                        [
                            'payment_id' => $paymentId,
                            'issued_date' => $ord['order_date'],
                            'total_amount' => $ord['total_amount'],
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]
                    );
                }
            }
        }
    }
}