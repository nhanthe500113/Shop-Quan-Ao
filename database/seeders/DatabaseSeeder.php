<?php

namespace Database\Seeders;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Chạy: php artisan migrate:fresh --seed
     * Thứ tự quan trọng: cái sau phụ thuộc dữ liệu của cái trước.
     */
    public function run(): void
    {
        Model::unguard();

        $this->call([
            UserSeeder::class,        // admin + khách hàng
            CatalogSeeder::class,     // danh mục, thương hiệu, khuyến mãi, sản phẩm + biến thể, bộ sưu tập
            SizeChartSeeder::class,   // bảng size cho chức năng tư vấn chọn size
            CouponSeeder::class,      // mã giảm giá
            ShopperSeeder::class,     // giỏ hàng + yêu thích mẫu
            OrderSeeder::class,       // đơn hàng mẫu (đủ trạng thái, đủ phương thức thanh toán)
        ]);

        Model::reguard();
    }
}
