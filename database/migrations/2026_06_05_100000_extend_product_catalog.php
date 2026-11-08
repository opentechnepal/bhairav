<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->foreignId('parent_id')->nullable()->after('shop_id')->constrained('categories')->nullOnDelete();
            $table->string('image')->nullable()->after('description');
            $table->string('meta_title')->nullable()->after('is_active');
            $table->string('meta_description')->nullable()->after('meta_title');
            $table->softDeletes();
            $table->index(['shop_id', 'parent_id', 'is_active']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->text('short_description')->nullable()->after('description');
            $table->unsignedInteger('low_stock_threshold')->default(5)->after('stock');
            $table->boolean('track_stock')->default(true)->after('low_stock_threshold');
            $table->decimal('weight', 10, 2)->nullable()->after('is_featured');
            $table->unsignedInteger('sort_order')->default(0)->after('weight');
            $table->softDeletes();
            $table->index(['shop_id', 'category_id', 'is_active', 'is_featured']);
            $table->index(['shop_id', 'price']);
        });

        if (Schema::hasColumn('products', 'stock') && ! Schema::hasColumn('products', 'stock_quantity')) {
            Schema::table('products', function (Blueprint $table) {
                $table->renameColumn('stock', 'stock_quantity');
            });
        }

        if (Schema::hasColumn('products', 'compare_at_price') && ! Schema::hasColumn('products', 'compare_price')) {
            Schema::table('products', function (Blueprint $table) {
                $table->renameColumn('compare_at_price', 'compare_price');
            });
        }

        Schema::table('product_images', function (Blueprint $table) {
            $table->string('alt_text')->nullable()->after('path');
            $table->index(['product_id', 'sort_order']);
        });

        Schema::table('product_variants', function (Blueprint $table) {
            $table->decimal('price_modifier', 10, 2)->default(0)->after('sku');
            $table->boolean('is_active')->default(true)->after('price');
            $table->unsignedInteger('sort_order')->default(0)->after('is_active');
        });

        if (Schema::hasColumn('product_variants', 'stock') && ! Schema::hasColumn('product_variants', 'stock_quantity')) {
            Schema::table('product_variants', function (Blueprint $table) {
                $table->renameColumn('stock', 'stock_quantity');
            });
        }

        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['shop_id', 'slug']);
        });

        Schema::create('product_tags', function (Blueprint $table) {
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $table->primary(['product_id', 'tag_id']);
        });

        Schema::create('product_attributes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['shop_id', 'name']);
        });

        Schema::create('product_attribute_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attribute_id')->constrained('product_attributes')->cascadeOnDelete();
            $table->string('value');
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['attribute_id', 'value']);
        });

        Schema::create('product_variant_attributes', function (Blueprint $table) {
            $table->foreignId('variant_id')->constrained('product_variants')->cascadeOnDelete();
            $table->foreignId('attribute_value_id')->constrained('product_attribute_values')->cascadeOnDelete();
            $table->primary(['variant_id', 'attribute_value_id']);
        });

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE products ADD FULLTEXT products_search_fulltext (name, description, sku)');
        }
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE products DROP INDEX products_search_fulltext');
        }

        Schema::dropIfExists('product_variant_attributes');
        Schema::dropIfExists('product_attribute_values');
        Schema::dropIfExists('product_attributes');
        Schema::dropIfExists('product_tags');
        Schema::dropIfExists('tags');

        Schema::table('product_variants', function (Blueprint $table) {
            if (Schema::hasColumn('product_variants', 'stock_quantity')) {
                $table->renameColumn('stock_quantity', 'stock');
            }
            $table->dropColumn(['price_modifier', 'is_active', 'sort_order']);
        });

        Schema::table('product_images', function (Blueprint $table) {
            $table->dropColumn('alt_text');
        });

        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'compare_price')) {
                $table->renameColumn('compare_price', 'compare_at_price');
            }
            if (Schema::hasColumn('products', 'stock_quantity')) {
                $table->renameColumn('stock_quantity', 'stock');
            }
            $table->dropSoftDeletes();
            $table->dropColumn(['short_description', 'low_stock_threshold', 'track_stock', 'weight', 'sort_order']);
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropConstrainedForeignId('parent_id');
            $table->dropColumn(['image', 'meta_title', 'meta_description']);
        });
    }
};
