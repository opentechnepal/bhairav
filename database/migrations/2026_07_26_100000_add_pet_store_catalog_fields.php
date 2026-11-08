<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->string('pet_type', 32)->nullable()->after('slug');
            $table->index(['shop_id', 'pet_type']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->string('brand')->nullable()->after('name');
        });

        Schema::table('product_variants', function (Blueprint $table) {
            $table->boolean('is_default')->default(false)->after('is_active');
            $table->unsignedInteger('weight_grams')->nullable()->after('stock_quantity');
        });

        Schema::table('shops', function (Blueprint $table) {
            $table->boolean('imepay_enabled')->default(false)->after('khalti_enabled');
        });
    }

    public function down(): void
    {
        Schema::table('shops', function (Blueprint $table) {
            $table->dropColumn('imepay_enabled');
        });

        Schema::table('product_variants', function (Blueprint $table) {
            $table->dropColumn(['is_default', 'weight_grams']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('brand');
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->dropIndex(['shop_id', 'pet_type']);
            $table->dropColumn('pet_type');
        });
    }
};
