<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100);
                $table->string('email', 100)->unique();
                $table->string('google_id')->nullable();
                $table->string('password')->nullable();
                $table->rememberToken();
                $table->string('phone', 20)->nullable();
                $table->text('address')->nullable();
                $table->enum('role', ['admin', 'customer'])->default('customer');
                $table->timestamps();
            });
        } else {
            Schema::table('users', function (Blueprint $table) {
                if (!Schema::hasColumn('users', 'google_id')) {
                    $table->string('google_id')->nullable()->after('email');
                }
                if (!Schema::hasColumn('users', 'phone')) {
                    $table->string('phone', 20)->nullable()->after('remember_token');
                }
                if (!Schema::hasColumn('users', 'address')) {
                    $table->text('address')->nullable()->after('phone');
                }
                if (!Schema::hasColumn('users', 'role')) {
                    $table->enum('role', ['admin', 'customer'])->default('customer')->after('address');
                }
            });
        }

        if (!Schema::hasTable('categories')) {
            Schema::create('categories', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100);
                $table->text('description')->nullable();
                $table->string('status', 255)->default('active');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('brands')) {
            Schema::create('brands', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100);
                $table->string('slug', 120)->unique();
                $table->text('description')->nullable();
                $table->string('status', 30)->default('active');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('promotions')) {
            Schema::create('promotions', function (Blueprint $table) {
                $table->id();
                $table->string('name', 255);
                $table->integer('discount_percent');
                $table->date('start_date')->nullable();
                $table->date('end_date')->nullable();
                $table->enum('status', ['active', 'inactive'])->default('active');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('product_variants')) {
            Schema::create('product_variants', function (Blueprint $table) {
                $table->id();
                $table->bigInteger('product_id'); // khớp với kiểu `bigint` trong db_shop_quan_ao.sql
                $table->string('color', 60);
                $table->string('size', 30);
                $table->string('sku', 80)->unique();
                $table->decimal('price', 12, 2)->nullable();
                $table->integer('quantity')->default(0);
                $table->timestamps();

                $table->index('product_id', 'idx_variant_product');
                $table->index(['color', 'size'], 'idx_variant_color_size');
            });

            // Chỉ thêm foreign key nếu kiểu dữ liệu của products.id khớp
            if (Schema::hasTable('products')) {
                $colType = DB::selectOne("SHOW COLUMNS FROM `products` WHERE Field = 'id'");
                $isUnsigned = $colType && str_contains(strtolower($colType->Type), 'unsigned');

                if ($isUnsigned) {
                    Schema::table('product_variants', function (Blueprint $table) {
                        $table->unsignedBigInteger('product_id')->change();
                        $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
                    });
                } else {
                    Schema::table('product_variants', function (Blueprint $table) {
                        $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
                    });
                }
            }
        }

        if (Schema::hasTable('products')) {
            Schema::table('products', function (Blueprint $table) {
                if (!Schema::hasColumn('products', 'brand_id')) {
                    $table->bigInteger('brand_id')->nullable()->after('category_id');
                    $table->index('brand_id', 'idx_product_brand');
                }
                if (!Schema::hasColumn('products', 'gender')) {
                    $table->enum('gender', ['male', 'female', 'unisex'])
                        ->default('unisex')
                        ->after('brand_id');
                    $table->index('gender', 'idx_product_gender');
                }
            });
        }

        if (!Schema::hasTable('collections')) {
            Schema::create('collections', function (Blueprint $table) {
                $table->id();
                $table->string('name', 255);
                $table->text('description')->nullable();
                $table->string('image', 255)->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('collection_products')) {
            Schema::create('collection_products', function (Blueprint $table) {
                $table->foreignId('collection_id')->constrained('collections')->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->primary(['collection_id', 'product_id']);
            });
        }

        if (!Schema::hasTable('wishlists')) {
            Schema::create('wishlists', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['user_id', 'product_id']);
            });
        }

        if (!Schema::hasTable('carts')) {
            Schema::create('carts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('cart_items')) {
            Schema::create('cart_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('cart_id')->constrained('carts')->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->integer('quantity')->default(1);
            });
        }

        if (!Schema::hasTable('orders')) {
            Schema::create('orders', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('receiver_name', 100);
                $table->string('receiver_phone', 20);
                $table->dateTime('order_date')->useCurrent();
                $table->text('shipping_address')->nullable();
                $table->text('note')->nullable();
                $table->decimal('total_amount', 12, 2);
                $table->enum('status', ['pending', 'confirmed', 'shipping', 'completed', 'cancelled'])->default('pending');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('order_items')) {
            Schema::create('order_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->integer('quantity');
                $table->decimal('price', 12, 2);
                $table->decimal('subtotal', 12, 2);
            });
        }

        if (!Schema::hasTable('payments')) {
            Schema::create('payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
                $table->decimal('amount', 12, 2);
                $table->enum('payment_method', ['COD', 'BANKING', 'MOMO', 'ZALOPAY'])->default('COD');
                $table->enum('payment_status', ['pending', 'paid', 'failed'])->default('pending');
                $table->string('transaction_code', 100)->nullable();
                $table->dateTime('payment_date')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('payment_history')) {
            Schema::create('payment_history', function (Blueprint $table) {
                $table->id();
                $table->foreignId('payment_id')->constrained('payments')->cascadeOnDelete();
                $table->string('old_status', 20)->nullable();
                $table->string('new_status', 20)->nullable();
                $table->string('note', 255)->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (!Schema::hasTable('invoices')) {
            Schema::create('invoices', function (Blueprint $table) {
                $table->id();
                $table->foreignId('payment_id')->constrained('payments')->cascadeOnDelete();
                $table->string('invoice_number', 50)->unique();
                $table->dateTime('issued_date')->useCurrent();
                $table->decimal('total_amount', 12, 2);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('payment_history');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('cart_items');
        Schema::dropIfExists('carts');
        Schema::dropIfExists('wishlists');
        Schema::dropIfExists('collection_products');
        Schema::dropIfExists('collections');
        Schema::dropIfExists('product_variants');
        Schema::dropIfExists('products');
        Schema::dropIfExists('promotions');
        Schema::dropIfExists('brands');
        Schema::dropIfExists('categories');
    }
};