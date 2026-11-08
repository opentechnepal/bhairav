<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('marketing_campaign_recipients')) {
            return;
        }

        if (Schema::hasIndex('marketing_campaign_recipients', 'mkt_campaign_recipient_unique')) {
            return;
        }

        Schema::table('marketing_campaign_recipients', function (Blueprint $table) {
            $table->unique(['marketing_campaign_id', 'marketing_contact_id'], 'mkt_campaign_recipient_unique');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('marketing_campaign_recipients') && Schema::hasIndex('marketing_campaign_recipients', 'mkt_campaign_recipient_unique')) {
            Schema::table('marketing_campaign_recipients', function (Blueprint $table) {
                $table->dropUnique('mkt_campaign_recipient_unique');
            });
        }
    }
};
