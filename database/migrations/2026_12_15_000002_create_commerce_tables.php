<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('slug', 120);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['tenant_id', 'slug'], 'uq_tenant_category_slug');
            $table->index(['tenant_id', 'is_active'], 'idx_categories_tenant_active');
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('name', 180);
            $table->string('slug', 180);
            $table->string('short_description', 500)->nullable();
            $table->longText('description')->nullable();
            $table->string('thumbnail_path', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['tenant_id', 'slug'], 'uq_tenant_product_slug');
            $table->index(['tenant_id', 'is_active'], 'idx_products_tenant_active');
            $table->index(['tenant_id', 'category_id'], 'idx_products_tenant_category');
        });

        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('sku', 80);
            $table->string('name', 120);
            $table->decimal('price', 12, 2)->default(0);
            $table->integer('stock_qty')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['tenant_id', 'sku'], 'uq_tenant_variant_sku');
            $table->index(['tenant_id', 'product_id'], 'idx_pv_tenant_product');
        });

        Schema::create('product_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('image_path', 255);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamp('created_at')->nullable()->useCurrent();

            $table->index(['tenant_id', 'product_id'], 'idx_pi_tenant_product');
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('customer_profile_id')->constrained('customer_profiles')->restrictOnDelete();
            $table->string('order_number', 50);
            $table->enum('status', ['pending', 'confirmed', 'shipping', 'completed', 'cancelled'])->default('pending');
            $table->enum('payment_method', ['cod'])->default('cod');
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->string('shipping_name', 120);
            $table->string('shipping_phone', 30);
            $table->text('shipping_address');
            $table->text('customer_note')->nullable();
            $table->timestamp('placed_at')->useCurrent();
            $table->timestamps();

            $table->unique(['tenant_id', 'order_number'], 'uq_tenant_order_number');
            $table->index(['tenant_id', 'customer_profile_id'], 'idx_orders_tenant_customer');
            $table->index(['tenant_id', 'status'], 'idx_orders_tenant_status');
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->string('product_name', 180);
            $table->string('variant_name', 120);
            $table->string('sku', 80);
            $table->decimal('unit_price', 12, 2);
            $table->unsignedInteger('quantity');
            $table->decimal('subtotal', 12, 2);
            $table->timestamp('created_at')->nullable()->useCurrent();

            $table->index(['tenant_id', 'order_id'], 'idx_oi_tenant_order');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('product_images');
        Schema::dropIfExists('product_variants');
        Schema::dropIfExists('products');
        Schema::dropIfExists('categories');
    }
};

