<?php

use App\Models\MarketingContact;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shops', function (Blueprint $table) {
            $table->string('store_mode', 32)->default('full_store')->after('is_active');
            $table->boolean('show_prices')->default(true)->after('store_mode');
            $table->string('inquiry_whatsapp', 20)->nullable()->after('support_phone');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('tracking_number')->nullable()->after('payment_gateway');
        });

        Schema::create('shop_pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->string('slug');
            $table->string('title');
            $table->text('body')->nullable();
            $table->boolean('is_published')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['shop_id', 'slug']);
        });

        Schema::table('marketing_contacts', function (Blueprint $table) {
            $table->uuid('unsubscribe_token')->nullable()->unique()->after('email');
        });

        if (Schema::hasTable('marketing_contacts')) {
            MarketingContact::query()
                ->whereNull('unsubscribe_token')
                ->each(fn (MarketingContact $contact) => $contact->update([
                    'unsubscribe_token' => (string) Str::uuid(),
                ]));
        }
    }

    public function down(): void
    {
        Schema::table('marketing_contacts', function (Blueprint $table) {
            $table->dropColumn('unsubscribe_token');
        });

        Schema::dropIfExists('shop_pages');

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('tracking_number');
        });

        Schema::table('shops', function (Blueprint $table) {
            $table->dropColumn(['store_mode', 'show_prices', 'inquiry_whatsapp']);
        });
    }
};
