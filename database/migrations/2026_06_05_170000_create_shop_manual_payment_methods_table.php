<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shop_manual_payment_methods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->string('type')->default('bank');
            $table->string('label');
            $table->boolean('is_enabled')->default(true);
            $table->string('qr_path')->nullable();
            $table->string('wallet_id')->nullable();
            $table->string('bank_name')->nullable();
            $table->string('account_name')->nullable();
            $table->string('account_number')->nullable();
            $table->string('branch')->nullable();
            $table->text('instructions')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        foreach (DB::table('shops')->where('manual_payment_enabled', true)->orderBy('id')->get() as $shop) {
            $hasLegacy = filled($shop->manual_payment_qr_path)
                || filled($shop->manual_payment_account_number)
                || filled($shop->manual_payment_bank_name)
                || filled($shop->manual_payment_account_name)
                || filled($shop->manual_payment_branch)
                || filled($shop->manual_payment_instructions);

            if (! $hasLegacy) {
                continue;
            }

            DB::table('shop_manual_payment_methods')->insert([
                'shop_id' => $shop->id,
                'type' => 'bank',
                'label' => $shop->manual_payment_label ?: 'Bank transfer',
                'is_enabled' => true,
                'qr_path' => $shop->manual_payment_qr_path,
                'bank_name' => $shop->manual_payment_bank_name,
                'account_name' => $shop->manual_payment_account_name,
                'account_number' => $shop->manual_payment_account_number,
                'branch' => $shop->manual_payment_branch,
                'instructions' => $shop->manual_payment_instructions,
                'sort_order' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_manual_payment_methods');
    }
};
