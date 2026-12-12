<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Dữ liệu cho chức năng "tư vấn chọn size": khách nhập chiều cao/cân nặng -> gợi ý size.
        Schema::create('size_charts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete(); // null = áp dụng chung
            $table->enum('gender', ['male', 'female', 'unisex'])->default('unisex');
            $table->string('size', 30);
            $table->unsignedSmallInteger('height_min')->nullable(); // cm
            $table->unsignedSmallInteger('height_max')->nullable();
            $table->unsignedSmallInteger('weight_min')->nullable(); // kg
            $table->unsignedSmallInteger('weight_max')->nullable();
            $table->decimal('chest_cm', 5, 1)->nullable();
            $table->decimal('waist_cm', 5, 1)->nullable();
            $table->decimal('hip_cm', 5, 1)->nullable();
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['category_id', 'gender', 'size'], 'idx_size_chart_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('size_charts');
    }
};
