<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hồ sơ số đo cơ thể của khách (dùng cho tư vấn chọn size): lưu lại để lần sau không phải nhập lại.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedSmallInteger('height_cm')->nullable()->after('address');
            $table->unsignedSmallInteger('weight_kg')->nullable()->after('height_cm');
            $table->enum('body_gender', ['male', 'female'])->nullable()->after('weight_kg');
            $table->enum('body_fit', ['tight', 'regular', 'loose'])->nullable()->after('body_gender');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['height_cm', 'weight_kg', 'body_gender', 'body_fit']);
        });
    }
};
