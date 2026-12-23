<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shop_categories', function (Blueprint $table) {
            $table->id();
            // With multi-tenancy the row belongs to a tenant; without it every row stays 0, the central level.
            $table->unsignedBigInteger('tenant_id')->default(0);
            $table->string('name');
            $table->string('slug');
            $table->timestamps();
            $table->unique(['tenant_id', 'slug']);
        });

        Schema::create('shop_products', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->default(0);
            $table->foreignId('category_id')->nullable()->constrained('shop_categories')->nullOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['tenant_id', 'slug']);
        });

        Schema::create('shop_variants', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->default(0)->index();
            $table->foreignId('product_id')->constrained('shop_products')->cascadeOnDelete();
            // Empty for a product that comes in one kind only.
            $table->string('name')->nullable();
            $table->string('sku', 100)->nullable();
            $table->decimal('price', 12, 2);
            // Null means it never runs out.
            $table->unsignedInteger('stock')->nullable();
            $table->unsignedSmallInteger('position');
            $table->timestamps();
        });

        Schema::create('shop_images', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->default(0)->index();
            $table->foreignId('product_id')->constrained('shop_products')->cascadeOnDelete();
            $table->string('path');
            $table->unsignedSmallInteger('position');
            $table->timestamps();
        });

        Schema::create('shop_shipping_methods', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->default(0)->index();
            $table->string('name');
            $table->decimal('price', 12, 2);
            $table->decimal('free_from', 12, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('shop_orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->default(0);
            $table->unsignedInteger('number');
            $table->string('reference', 40)->unique();
            $table->string('status', 20);
            $table->string('customer_name');
            $table->string('email');
            $table->string('phone', 50)->nullable();
            $table->string('address');
            $table->string('postal_code', 20);
            $table->string('city');
            $table->string('country');
            $table->text('note')->nullable();
            // Copied, so an order stays as it was when products, prices or shipping change.
            $table->string('shipping_method');
            $table->string('payment_method', 50);
            $table->string('currency', 3);
            $table->decimal('subtotal', 12, 2);
            $table->decimal('shipping', 12, 2);
            $table->decimal('total', 12, 2);
            $table->decimal('tax', 12, 2)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'number']);
        });

        Schema::create('shop_order_lines', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->default(0)->index();
            $table->foreignId('order_id')->constrained('shop_orders')->cascadeOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained('shop_variants')->nullOnDelete();
            $table->string('product_name');
            $table->string('variant_name')->nullable();
            $table->string('sku', 100)->nullable();
            $table->decimal('unit_price', 12, 2);
            $table->unsignedInteger('quantity');
            $table->decimal('total', 12, 2);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_order_lines');
        Schema::dropIfExists('shop_orders');
        Schema::dropIfExists('shop_shipping_methods');
        Schema::dropIfExists('shop_images');
        Schema::dropIfExists('shop_variants');
        Schema::dropIfExists('shop_products');
        Schema::dropIfExists('shop_categories');
    }
};
