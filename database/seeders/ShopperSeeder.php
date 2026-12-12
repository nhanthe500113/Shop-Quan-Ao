<?php

namespace Database\Seeders;

use App\Models\Cart;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Database\Seeder;

class ShopperSeeder extends Seeder
{
    public function run(): void
    {
        $ngan = User::where('email', 'ngan.bui@example.com')->firstOrFail();
        $khoa = User::where('email', 'khoa.tran@example.com')->firstOrFail();

        // Yêu thích mẫu
        $ngan->wishlistProducts()->syncWithoutDetaching($this->ids(['RC-JKT-001', 'RC-TEE-002', 'RC-DRESS-001', 'RC-SHOE-001']));
        $khoa->wishlistProducts()->syncWithoutDetaching($this->ids(['RC-JEAN-001', 'RC-POLO-001']));

        // Giỏ hàng mẫu của Ngân: cùng 1 sản phẩm nhưng khác màu/size -> 2 dòng riêng (test biến thể trong giỏ)
        $cart = Cart::create(['user_id' => $ngan->id]);
        $lines = [
            ['RC-JKT-002', 'Xanh Navy', 'M', 1],
            ['RC-JKT-002', 'Đen', 'L', 1],
            ['RC-TEE-001', 'Trắng', 'M', 2],
        ];

        foreach ($lines as [$sku, $color, $size, $qty]) {
            $product = Product::where('sku', $sku)->firstOrFail();
            $variant = ProductVariant::where('product_id', $product->id)->where('color', $color)->where('size', $size)->firstOrFail();

            $cart->cartItems()->create([
                'product_id' => $product->id,
                'variant_id' => $variant->id,
                'quantity' => $qty,
            ]);
        }
        // Khoa có tài khoản nhưng giỏ trống (test trạng thái "giỏ hàng trống")
    }

    private function ids(array $skus): array
    {
        return Product::whereIn('sku', $skus)->pluck('id')->all();
    }
}
