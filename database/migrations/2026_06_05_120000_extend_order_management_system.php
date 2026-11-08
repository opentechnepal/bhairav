<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('addresses', function (Blueprint $table) {
            $table->string('first_name')->nullable()->after('label');
            $table->string('last_name')->nullable()->after('first_name');
            $table->string('address_line_1')->nullable()->after('phone');
            $table->string('address_line_2')->nullable()->after('address_line_1');
            $table->string('city')->nullable()->after('address_line_2');
            $table->string('state')->nullable()->after('city');
            $table->string('postal_code', 20)->nullable()->after('state');
            $table->string('country_code', 2)->default('NP')->after('postal_code');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('coupon_id')->nullable()->after('user_id')->constrained()->nullOnDelete();
            $table->json('shipping_address')->nullable()->after('shipping_street');
            $table->json('billing_address')->nullable()->after('shipping_address');
            $table->string('payment_status')->default('pending')->after('status');
            $table->string('payment_method')->nullable()->after('payment_status');
            $table->string('payment_reference')->nullable()->after('payment_method');
            $table->decimal('discount_amount', 12, 2)->default(0)->after('subtotal');
            $table->decimal('tax_amount', 12, 2)->default(0)->after('discount_amount');
            $table->text('admin_notes')->nullable()->after('notes');
            $table->timestamp('shipped_at')->nullable()->after('admin_notes');
            $table->timestamp('delivered_at')->nullable()->after('shipped_at');
            $table->timestamp('cancelled_at')->nullable()->after('delivered_at');
            $table->softDeletes();
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->foreignId('variant_id')->nullable()->after('product_id')->constrained('product_variants')->nullOnDelete();
            $table->string('variant_label')->nullable()->after('variant_name');
            $table->string('sku')->nullable()->after('variant_label');
            $table->decimal('subtotal', 12, 2)->nullable()->after('unit_price');
        });

        Schema::create('order_status_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('status');
            $table->text('note')->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });

        $this->migrateOrderStatuses();
        $this->backfillShippingAddresses();
        $this->backfillOrderItemSubtotals();
    }

    public function down(): void
    {
        Schema::dropIfExists('order_status_history');

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('variant_id');
            $table->dropColumn(['variant_label', 'sku', 'subtotal']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropConstrainedForeignId('coupon_id');
            $table->dropColumn([
                'shipping_address', 'billing_address', 'payment_status', 'payment_method',
                'payment_reference', 'discount_amount', 'tax_amount', 'admin_notes',
                'shipped_at', 'delivered_at', 'cancelled_at',
            ]);
        });

        Schema::table('addresses', function (Blueprint $table) {
            $table->dropColumn([
                'first_name', 'last_name', 'address_line_1', 'address_line_2',
                'city', 'state', 'postal_code', 'country_code',
            ]);
        });
    }

    protected function migrateOrderStatuses(): void
    {
        $statusMap = [
            'pending_payment' => 'pending',
            'pending_manual_payment' => 'pending',
            'pending_cod' => 'pending',
            'confirmed_cod' => 'confirmed',
            'collected' => 'confirmed',
            'paid' => 'confirmed',
            'processing' => 'processing',
            'shipped' => 'shipped',
            'delivered' => 'delivered',
            'cancelled' => 'cancelled',
            'refunded' => 'refunded',
        ];

        foreach ($statusMap as $old => $new) {
            DB::table('orders')->where('status', $old)->update(['status' => $new]);
        }

        DB::table('orders')->whereIn('status', ['confirmed', 'processing', 'shipped', 'delivered'])
            ->where('payment_gateway', '!=', 'cod')
            ->whereNotNull('payment_gateway')
            ->update(['payment_status' => 'paid']);

        DB::table('orders')->where('status', 'cancelled')->update(['cancelled_at' => DB::raw('updated_at')]);
        DB::table('orders')->where('status', 'shipped')->update(['shipped_at' => DB::raw('updated_at')]);
        DB::table('orders')->where('status', 'delivered')->update(['delivered_at' => DB::raw('updated_at')]);

        DB::table('orders')->whereNull('payment_method')->update([
            'payment_method' => DB::raw('payment_gateway'),
        ]);
    }

    protected function backfillShippingAddresses(): void
    {
        DB::table('orders')->orderBy('id')->chunkById(100, function ($orders) {
            foreach ($orders as $order) {
                $shippingAddress = json_encode([
                    'first_name' => explode(' ', $order->customer_name, 2)[0] ?? $order->customer_name,
                    'last_name' => explode(' ', $order->customer_name, 2)[1] ?? '',
                    'phone' => $order->customer_phone,
                    'email' => $order->customer_email,
                    'address_line_1' => $order->shipping_street,
                    'city' => $order->shipping_municipality,
                    'state' => $order->shipping_province,
                    'district' => $order->shipping_district,
                    'ward' => $order->shipping_ward,
                    'country_code' => 'NP',
                ]);

                DB::table('orders')->where('id', $order->id)->update([
                    'shipping_address' => $shippingAddress,
                ]);
            }
        });
    }

    protected function backfillOrderItemSubtotals(): void
    {
        DB::table('order_items')->whereNull('subtotal')->update([
            'subtotal' => DB::raw('line_total'),
        ]);

        if (DB::getDriverName() === 'mysql') {
            DB::statement('
                UPDATE order_items oi
                LEFT JOIN product_variants pv ON pv.product_id = oi.product_id AND pv.name = oi.variant_name
                SET oi.variant_id = pv.id,
                    oi.variant_label = COALESCE(oi.variant_label, oi.variant_name),
                    oi.sku = pv.sku
                WHERE oi.variant_label IS NULL OR oi.variant_id IS NULL
            ');

            return;
        }

        DB::table('order_items')
            ->where(function ($query) {
                $query->whereNull('variant_label')->orWhereNull('variant_id');
            })
            ->orderBy('id')
            ->chunkById(100, function ($items) {
                foreach ($items as $item) {
                    $variant = DB::table('product_variants')
                        ->where('product_id', $item->product_id)
                        ->where('name', $item->variant_name)
                        ->first(['id', 'sku']);

                    DB::table('order_items')->where('id', $item->id)->update([
                        'variant_id' => $variant?->id,
                        'variant_label' => $item->variant_label ?? $item->variant_name,
                        'sku' => $variant?->sku,
                    ]);
                }
            });
    }
};
