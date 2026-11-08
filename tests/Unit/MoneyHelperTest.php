<?php

namespace Tests\Unit;

use App\Helpers\MoneyHelper;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class MoneyHelperTest extends TestCase
{
    public function test_formats_amount_with_configured_prefix(): void
    {
        Config::set('shop.currency_prefix', 'Rs. ');

        $this->assertSame('Rs. 1,800.50', MoneyHelper::format(1800.5));
    }

    public function test_currency_defaults_to_npr(): void
    {
        Config::set('shop.currency', 'NPR');

        $this->assertSame('NPR', MoneyHelper::currency());
    }
}
