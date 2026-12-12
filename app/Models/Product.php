<?php

namespace App\Models;

use App\Models\Concerns\GeneratesSlug;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Product extends Model
{
    use HasFactory, GeneratesSlug;

    protected $fillable = [
        'category_id',
        'brand_id',
        'promotion_id',
        'gender',
        'sku',
        'name',
        'slug',
        'description',
        'image',
        'price',
        'quantity',
        'status',
        'meta_title',
        'meta_description',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    public function promotion()
    {
        return $this->belongsTo(Promotion::class, 'promotion_id');
    }

    public function variants()
    {
        return $this->hasMany(ProductVariant::class, 'product_id');
    }

    public function images()
    {
        return $this->hasMany(ProductImage::class, 'product_id')->orderBy('sort_order');
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class, 'product_id');
    }

    public function collections()
    {
        return $this->belongsToMany(Collection::class, 'collection_products', 'product_id', 'collection_id');
    }

    /**
     * Quy ước: products.quantity = tổng tồn kho của các biến thể.
     * Gọi sau mỗi lần thay đổi tồn kho biến thể (đặt hàng, huỷ đơn, nhập hàng).
     */
    public function syncStockFromVariants(): void
    {
        if ($this->variants()->exists()) {
            $this->forceFill(['quantity' => (int) $this->variants()->sum('quantity')])->save();
        }
    }

    /**
     * Đường dẫn ảnh dùng cho <img>. Hỗ trợ: tên file (nằm trong public/images/products/),
     * đường dẫn bắt đầu bằng "/" (ảnh upload kiểu cũ /uploads/...) và URL đầy đủ.
     */
    public function getImageUrlAttribute(): string
    {
        $img = (string) $this->image;

        if ($img === '') {
            return asset('images/default-product.png');
        }
        if (Str::startsWith($img, ['http://', 'https://'])) {
            return $img;
        }
        if (Str::startsWith($img, '/')) {
            return asset(ltrim($img, '/'));
        }

        return asset('images/products/' . $img);
    }

    /** Khuyến mãi giảm % đang chạy của sản phẩm (null nếu không có / hết hạn / đang tắt). */
    public function currentPromotion(): ?Promotion
    {
        $promo = $this->promotion;

        return $promo && $promo->isRunning() ? $promo : null;
    }

    /**
     * Giá bán thực tế sau khuyến mãi %. $basePrice = giá gốc cần tính (giá biến thể nếu có),
     * bỏ trống thì dùng giá sản phẩm. Dùng chung cho giỏ hàng/thanh toán để giá luôn khớp.
     */
    public function salePrice(?float $basePrice = null): float
    {
        $base = $basePrice ?? (float) $this->price;
        $promo = $this->currentPromotion();

        if (!$promo) {
            return $base;
        }

        return (float) round($base * (100 - $promo->discount_percent) / 100);
    }
}
