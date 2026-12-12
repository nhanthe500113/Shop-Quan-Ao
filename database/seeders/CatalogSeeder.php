<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Promotion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Danh mục, thương hiệu, khuyến mãi, sản phẩm + biến thể (màu/size), bộ sưu tập.
 *
 * ẢNH SẢN PHẨM: đặt file vào public/images/products/ đúng theo tên ở cột 'image' bên dưới.
 * (Muốn đổi tên ảnh chỉ cần sửa cột 'image' rồi chạy lại: php artisan migrate:fresh --seed)
 */
class CatalogSeeder extends Seeder
{
    private const SIZES = [
        'clothes' => ['S', 'M', 'L', 'XL'],
        'shoes' => ['38', '39', '40', '41', '42', '43'],
        'belt' => ['100', '105', '110'],
        'free' => ['Free size'],
    ];

    private const COLOR_CODES = [
        'Đen' => 'BLK', 'Trắng' => 'WHT', 'Xám' => 'GRY', 'Be' => 'BEI', 'Nâu Bò' => 'BRN',
        'Xanh Navy' => 'NVY', 'Xanh Rêu' => 'OLV', 'Hồng Pastel' => 'PNK', 'Xanh Denim' => 'DNM',
        'Xanh Nhạt' => 'LBL', 'Bạc' => 'SLV', 'Vàng' => 'GLD', 'Đỏ Đô' => 'RED',
    ];

    public function run(): void
    {
        $today = Carbon::today();

        // 1. Danh mục -------------------------------------------------------------------------
        $categoryData = [
            ['Áo Thun', 'Áo thun cotton, áo thun basic, graphic tee'],
            ['Áo Sơ Mi', 'Áo sơ mi tay dài, tay ngắn, form rộng'],
            ['Áo Polo', 'Áo polo cá sấu, polo thể thao'],
            ['Áo Khoác', 'Áo khoác, jacket, hoodie, windbreaker'],
            ['Quần Jeans', 'Quần jean ống rộng, ống đứng, dáng ôm'],
            ['Quần Short', 'Quần short, quần cargo ngắn, quần thể thao'],
            ['Quần Tây & Kaki', 'Quần tây, quần kaki, quần chino'],
            ['Váy & Đầm', 'Đầm suông, chân váy xếp ly, chân váy jean'],
            ['Túi Xách', 'Túi đeo chéo, tote bag, balo, ví'],
            ['Giày', 'Sneaker, giày thể thao, giày lười, sandal'],
            ['Mũ & Nón', 'Nón lưỡi trai, mũ bucket, mũ len'],
            ['Thắt Lưng', 'Thắt lưng da, dây nịt vải'],
            ['Trang Sức', 'Vòng tay, dây chuyền, nhẫn, khuyên tai'],
        ];

        $categories = [];
        foreach ($categoryData as [$name, $desc]) {
            $categories[$name] = Category::create([
                'name' => $name,
                'description' => $desc,
                'meta_description' => 'Mua ' . Str::lower($name) . ' chính hãng tại RedCherry: ' . Str::lower($desc) . '. Giao nhanh, đổi trả dễ dàng.',
                'status' => 'active',
            ]);
        }

        // 2. Thương hiệu ----------------------------------------------------------------------
        $brandData = [
            'redcherry' => ['RedCherry', 'Local brand streetwear RedCherry'],
            'urbancore' => ['UrbanCore', 'Trang phục cơ bản dễ phối đồ'],
            'ateliervn' => ['AtelierVN', 'Thiết kế hiện đại, chỉn chu'],
            'saigondenim' => ['Saigon Denim', 'Chuyên denim và đồ jean phong cách Sài Gòn'],
        ];

        $brands = [];
        foreach ($brandData as $slug => [$name, $desc]) {
            $brands[$slug] = Brand::create(['name' => $name, 'slug' => $slug, 'description' => $desc, 'status' => 'active']);
        }

        // 3. Khuyến mãi theo sản phẩm (giảm %) ------------------------------------------------
        $promos = [
            'new' => Promotion::create([
                'name' => 'Ưu Đãi Mùa Mới', 'discount_percent' => 15,
                'start_date' => $today->copy()->subDays(5), 'end_date' => $today->copy()->addDays(20), 'status' => 'active',
            ]),
            'flash' => Promotion::create([
                'name' => 'Flash Sale 12.12', 'discount_percent' => 30,
                'start_date' => $today->copy()->subDay(), 'end_date' => $today->copy()->addDays(3), 'status' => 'active',
            ]),
            // Đã hết hạn: sản phẩm gắn khuyến mãi này KHÔNG được hiển thị giá giảm (dùng để test)
            'expired' => Promotion::create([
                'name' => 'Sale Hè 2026', 'discount_percent' => 20,
                'start_date' => $today->copy()->subDays(90), 'end_date' => $today->copy()->subDays(30), 'status' => 'active',
            ]),
            // Chưa bắt đầu / đang tắt (chưa gắn sản phẩm nào)
            'upcoming' => Promotion::create([
                'name' => 'Black Friday', 'discount_percent' => 40,
                'start_date' => $today->copy()->addDays(60), 'end_date' => $today->copy()->addDays(63), 'status' => 'inactive',
            ]),
        ];

        // 4. Sản phẩm + biến thể --------------------------------------------------------------
        // sku, danh mục, thương hiệu, giới tính, khuyến mãi, tên, giá, ảnh, bộ size, màu, mô tả [, trạng thái]
        $products = [
            // --- Áo Thun
            ['RC-TEE-001', 'Áo Thun', 'urbancore', 'unisex', null, 'Áo Thun Basic Cotton', 180000, 'ao-thun-basic-cotton.jpg', 'clothes', ['Trắng', 'Đen', 'Xám'],
                'Áo thun cotton 100% thoáng mát, thấm hút tốt, form regular dễ phối đồ hằng ngày.'],
            ['RC-TEE-002', 'Áo Thun', 'redcherry', 'unisex', 'new', 'Áo Thun Oversize Form Rộng', 279000, 'ao-thun-oversize.jpg', 'clothes', ['Be', 'Đen'],
                'Form oversize hiện đại, vải cotton dày dặn 250gsm đứng form, không bai xù sau nhiều lần giặt.'],
            ['RC-TEE-003', 'Áo Thun', 'ateliervn', 'female', null, 'Áo Thun Nữ Crop Top Ôm Dáng', 199000, 'ao-thun-crop-top-nu.jpg', 'clothes', ['Trắng', 'Hồng Pastel'],
                'Áo crop top ôm nhẹ, chất thun gân co giãn 4 chiều, tôn vòng eo.'],
            // --- Áo Sơ Mi
            ['RC-SHIRT-001', 'Áo Sơ Mi', 'urbancore', 'male', null, 'Áo Sơ Mi Oxford Tay Dài', 349000, 'ao-so-mi-oxford.jpg', 'clothes', ['Trắng', 'Xanh Navy'],
                'Vải Oxford dệt chéo bền đẹp, ít nhăn, phù hợp đi làm lẫn đi chơi.'],
            ['RC-SHIRT-002', 'Áo Sơ Mi', 'ateliervn', 'female', null, 'Áo Sơ Mi Nữ Cổ Đức Form Rộng', 299000, 'ao-so-mi-nu-co-duc.jpg', 'clothes', ['Trắng', 'Hồng Pastel'],
                'Chất vải mềm mịn, ít nhăn, form rộng thoải mái và tôn dáng.'],
            // --- Áo Polo
            ['RC-POLO-001', 'Áo Polo', 'urbancore', 'male', null, 'Áo Polo Cá Sấu Classic', 329000, 'ao-polo-ca-sau.jpg', 'clothes', ['Đen', 'Xanh Navy', 'Trắng'],
                'Vải cá sấu cotton 4 chiều, cổ bo dệt không bai, thương hiệu may chuẩn form.'],
            ['RC-POLO-002', 'Áo Polo', 'redcherry', 'male', null, 'Áo Polo Thể Thao Dry-Fit', 289000, 'ao-polo-the-thao.jpg', 'clothes', ['Xám', 'Đen'],
                'Vải dry-fit nhanh khô, thoáng khí, phù hợp chơi thể thao.'],
            // --- Áo Khoác
            ['RC-JKT-001', 'Áo Khoác', 'redcherry', 'unisex', 'new', 'Áo Jacket Leather Đen Premium', 899000, 'ao-jacket-leather.jpg', 'clothes', ['Đen', 'Nâu Bò'],
                'Chất liệu da PU phân tầng cao cấp, bề mặt lỳ sang trọng, chống thấm. Size XL có giá riêng.'],
            ['RC-JKT-002', 'Áo Khoác', 'ateliervn', 'unisex', 'new', 'Áo Khoác Windbreaker Chống Nước', 650000, 'ao-khoac-windbreaker.jpg', 'clothes', ['Xanh Navy', 'Đen'],
                'Áo gió chống nước nhẹ, cản gió cực tốt, có thể gấp gọn bỏ túi.'],
            ['RC-JKT-003', 'Áo Khoác', 'urbancore', 'unisex', 'flash', 'Áo Hoodie Nỉ Bông', 459000, 'ao-hoodie-ni-bong.jpg', 'clothes', ['Xám', 'Đen', 'Be'],
                'Nỉ bông dày dặn giữ ấm, mũ 2 lớp, túi kangaroo tiện lợi.'],
            // --- Quần Jeans
            ['RC-JEAN-001', 'Quần Jeans', 'saigondenim', 'male', null, 'Quần Jean Ống Rộng', 450000, 'quan-jean-ong-rong.jpg', 'clothes', ['Xanh Denim', 'Đen'],
                'Quần jean chất denim cao cấp, ống rộng phong cách streetwear.'],
            ['RC-JEAN-002', 'Quần Jeans', 'saigondenim', 'female', null, 'Quần Jean Nữ Lưng Cao', 480000, 'quan-jean-nu-lung-cao.jpg', 'clothes', ['Xanh Nhạt', 'Đen'],
                'Lưng cao hack dáng, denim co giãn nhẹ, ôm vừa vặn không bó.'],
            ['RC-JEAN-003', 'Quần Jeans', 'saigondenim', 'male', null, 'Quần Jean Rách Gối (Ngừng bán)', 390000, 'quan-jean-rach-goi.jpg', 'clothes', ['Xanh Denim'],
                'Mẫu quần jean rách gối, hiện đã ngừng kinh doanh.', 'inactive'],
            // --- Quần Short
            ['RC-SHORT-001', 'Quần Short', 'redcherry', 'male', null, 'Quần Cargo Túi Hộp', 459000, 'quan-cargo-tui-hop.jpg', 'clothes', ['Đen', 'Xám'],
                'Quần túi hộp phong cách cá tính năng động.'],
            ['RC-SHORT-002', 'Quần Short', 'urbancore', 'unisex', 'expired', 'Quần Short Kaki Basic', 259000, 'quan-short-kaki.jpg', 'clothes', ['Be', 'Xanh Rêu'],
                'Kaki mềm, dáng ngang gối.'],
            // --- Quần Tây & Kaki
            ['RC-PANT-001', 'Quần Tây & Kaki', 'urbancore', 'male', null, 'Quần Kaki Chino Slim', 389000, 'quan-kaki-chino.jpg', 'clothes', ['Be', 'Xanh Navy'],
                'Quần chino slim fit, vải kaki co giãn, mặc đi làm hay đi chơi đều đẹp.'],
            // --- Váy & Đầm
            ['RC-DRESS-001', 'Váy & Đầm', 'ateliervn', 'female', null, 'Đầm Suông Thanh Lịch RedCherry', 520000, 'dam-suong-thanh-lich.jpg', 'clothes', ['Đen', 'Đỏ Đô'],
                'Form suông nhẹ nhàng, dễ mặc đi làm hoặc dạo phố.'],
            ['RC-DRESS-002', 'Váy & Đầm', 'ateliervn', 'female', 'new', 'Chân Váy Xếp Ly', 320000, 'chan-vay-xep-ly.jpg', 'clothes', ['Be', 'Đen'],
                'Chân váy xếp ly dáng dài, chất vải rủ nhẹ, cạp chun thoải mái.'],
            // --- Túi Xách
            ['RC-BAG-001', 'Túi Xách', 'redcherry', 'unisex', null, 'Túi Đeo Chéo Mini', 350000, 'tui-deo-cheo-mini.jpg', 'free', ['Đen', 'Nâu Bò', 'Be'],
                'Túi đeo chéo nhỏ gọn đựng vừa điện thoại, ví và chìa khoá, da PU chống nước.'],
            // --- Giày
            ['RC-SHOE-001', 'Giày', 'urbancore', 'unisex', 'flash', 'Giày Sneaker Trắng Basic', 690000, 'giay-sneaker-trang.jpg', 'shoes', ['Trắng', 'Đen'],
                'Sneaker da tổng hợp, đế cao su êm, kiểu dáng tối giản dễ phối mọi outfit.'],
            ['RC-SHOE-002', 'Giày', 'redcherry', 'unisex', null, 'Sandal Quai Ngang Đế Êm', 290000, 'sandal-quai-ngang.jpg', 'shoes', ['Đen', 'Nâu Bò'],
                'Sandal quai ngang đế EVA siêu nhẹ, chống trượt.'],
            // --- Mũ & Nón
            ['RC-HAT-001', 'Mũ & Nón', 'redcherry', 'unisex', null, 'Nón Lưỡi Trai Logo Thêu', 149000, 'non-luoi-trai.jpg', 'free', ['Đen', 'Be'],
                'Nón lưỡi trai cotton, logo RedCherry thêu nổi, khoá điều chỉnh phía sau.'],
            // --- Thắt Lưng
            ['RC-BELT-001', 'Thắt Lưng', 'urbancore', 'male', null, 'Thắt Lưng Da Khoá Kim', 259000, 'that-lung-da.jpg', 'belt', ['Đen', 'Nâu Bò'],
                'Dây nịt da bò thật, khoá kim loại không gỉ, đục lỗ điều chỉnh.'],
            // --- Trang Sức
            ['RC-JEW-001', 'Trang Sức', 'ateliervn', 'unisex', null, 'Dây Chuyền Bạc Mặt Tròn', 320000, 'day-chuyen-bac.jpg', 'free', ['Bạc', 'Vàng'],
                'Dây chuyền bạc 925 mặt tròn tối giản, không đen, hợp cả nam và nữ.'],
        ];

        // Các trường hợp đặc biệt để test giao diện:
        //  - RC-POLO-002 : HẾT HÀNG toàn bộ (active nhưng quantity = 0)
        //  - RC-JEAN-003 : status = inactive (không được hiện trên cửa hàng)
        //  - RC-SHORT-001: tồn kho thấp (1 / biến thể, tổng 8 -> báo "Sắp hết hàng")
        //  - RC-SHORT-002: gắn khuyến mãi ĐÃ HẾT HẠN (không được hiện giá giảm)
        //  - RC-JKT-001  : size XL có giá riêng (+30.000đ)
        //  - một vài biến thể hết hàng lẻ (xem $fixedStockByVariant)
        // Tồn kho: mặc định ngẫu nhiên-nhưng-cố-định 6..25 / biến thể; một số trường hợp đặc biệt để test.
        $fixedStockBySku = ['RC-POLO-002' => 0, 'RC-JEAN-003' => 0, 'RC-SHORT-001' => 1];
        $fixedStockByVariant = ['RC-TEE-002|Be|XL' => 0, 'RC-TEE-002|Đen|S' => 0, 'RC-SHOE-001|Trắng|43' => 0];

        $byName = [];
        foreach ($products as $i => $p) {
            [$sku, $catName, $brandSlug, $gender, $promoKey, $name, $price, $image, $sizeSet, $colors, $desc] = $p;
            $status = $p[11] ?? 'active';

            $product = Product::create([
                'category_id' => $categories[$catName]->id,
                'brand_id' => $brands[$brandSlug]->id,
                'promotion_id' => $promoKey ? $promos[$promoKey]->id : null,
                'gender' => $gender,
                'sku' => $sku,
                'name' => $name,
                'description' => $desc,
                'image' => $image,
                'price' => $price,
                'quantity' => 0,
                'status' => $status,
                'meta_title' => $name . ' | RedCherry',
                'meta_description' => Str::limit($desc, 150, '…'),
                'created_at' => Carbon::now()->subHours(count($products) - $i),
                'updated_at' => Carbon::now(),
            ]);

            foreach ($colors as $color) {
                foreach (self::SIZES[$sizeSet] as $size) {
                    $key = $sku . '|' . $color . '|' . $size;
                    $qty = $fixedStockByVariant[$key]
                        ?? $fixedStockBySku[$sku]
                        ?? (6 + (crc32($key) % 20));

                    ProductVariant::create([
                        'product_id' => $product->id,
                        'color' => $color,
                        'size' => $size,
                        'sku' => $sku . '-' . (self::COLOR_CODES[$color] ?? 'CLR') . '-' . Str::upper(str_replace(' ', '', $size)),
                        // Biến thể có giá riêng: Jacket Leather size XL đắt hơn 30k (test giá theo biến thể)
                        'price' => ($sku === 'RC-JKT-001' && $size === 'XL') ? $price + 30000 : null,
                        'quantity' => $qty,
                    ]);
                }
            }

            $product->syncStockFromVariants();
            $byName[$sku] = $product;
        }

        // 5. Bộ sưu tập -----------------------------------------------------------------------
        $collections = [
            ['RedCherry Signature', 'Bộ sưu tập nổi bật của RedCherry', 'ao-jacket-leather.jpg', ['RC-JKT-001', 'RC-TEE-002', 'RC-SHORT-001', 'RC-HAT-001', 'RC-SHOE-001']],
            ['Mùa Đông Ấm Áp', 'Áo khoác, hoodie và phụ kiện giữ ấm cho mùa lạnh', 'ao-hoodie-ni-bong.jpg', ['RC-JKT-002', 'RC-JKT-003', 'RC-JKT-001', 'RC-JEAN-001']],
            ['Đi Làm Thanh Lịch', 'Sơ mi, quần kaki và đầm công sở', 'ao-so-mi-oxford.jpg', ['RC-SHIRT-001', 'RC-SHIRT-002', 'RC-PANT-001', 'RC-DRESS-001', 'RC-BELT-001']],
        ];

        foreach ($collections as [$name, $desc, $image, $skus]) {
            $collection = Collection::create(['name' => $name, 'description' => $desc, 'image' => $image]);
            $collection->products()->sync(array_map(fn ($sku) => $byName[$sku]->id, $skus));
        }
    }
}
