<?php

namespace App\Models;

use App\Models\Concerns\GeneratesSlug;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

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
}
