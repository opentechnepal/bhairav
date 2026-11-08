<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shops', function (Blueprint $table) {
            $table->boolean('manual_payment_enabled')->default(false)->after('cod_enabled');
            $table->string('manual_payment_label')->nullable()->after('manual_payment_enabled');
            $table->string('manual_payment_qr_path')->nullable()->after('manual_payment_label');
            $table->text('manual_payment_instructions')->nullable()->after('manual_payment_qr_path');
            $table->string('manual_payment_bank_name')->nullable()->after('manual_payment_instructions');
            $table->string('manual_payment_account_name')->nullable()->after('manual_payment_bank_name');
            $table->string('manual_payment_account_number')->nullable()->after('manual_payment_account_name');
            $table->string('manual_payment_branch')->nullable()->after('manual_payment_account_number');
        });
    }

    public function down(): void
    {
        Schema::table('shops', function (Blueprint $table) {
            $table->dropColumn([
                'manual_payment_enabled',
                'manual_payment_label',
                'manual_payment_qr_path',
                'manual_payment_instructions',
                'manual_payment_bank_name',
                'manual_payment_account_name',
                'manual_payment_account_number',
                'manual_payment_branch',
            ]);
        });
    }
};
