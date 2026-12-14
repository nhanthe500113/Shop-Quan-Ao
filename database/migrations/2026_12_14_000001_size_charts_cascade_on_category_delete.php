<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Xoá danh mục thì xoá luôn bảng size RIÊNG của danh mục đó.
     * (Trước đây FK là SET NULL: bảng riêng bị biến thành dòng "bảng chung" và đè lên bảng chung thật.)
     */
    public function up(): void
    {
        Schema::table('size_charts', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
            $table->foreign('category_id')->references('id')->on('categories')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('size_charts', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
            $table->foreign('category_id')->references('id')->on('categories')->nullOnDelete();
        });
    }
};
