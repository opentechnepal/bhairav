<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shops', function (Blueprint $table) {
            $table->boolean('cod_enabled')->default(true)->after('khalti_enabled');
        });

        Schema::create('shipping_zones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('province')->nullable();
            $table->string('district')->nullable();
            $table->decimal('rate', 12, 2);
            $table->timestamps();

            $table->index(['shop_id', 'province', 'district']);
        });

        Schema::create('shop_users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role')->default('merchant');
            $table->timestamps();

            $table->unique(['shop_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_users');
        Schema::dropIfExists('shipping_zones');
        Schema::table('shops', function (Blueprint $table) {
            $table->dropColumn('cod_enabled');
        });
    }
};
