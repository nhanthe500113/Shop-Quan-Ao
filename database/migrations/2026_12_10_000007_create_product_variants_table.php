<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('color', 60);
            $table->string('size', 30);
            $table->string('sku', 80)->unique();
            $table->decimal('price', 12, 2)->nullable(); // null = dùng giá của sản phẩm
            $table->integer('quantity')->default(0);
            $table->timestamps();

            $table->unique(['product_id', 'color', 'size'], 'uq_variant_product_color_size');
            $table->index(['color', 'size'], 'idx_variant_color_size');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_variants');
    }
};
