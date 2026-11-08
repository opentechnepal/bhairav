<?php

namespace App\View\Composers;

use App\Support\ShopContext;
use Illuminate\View\View;

class ShopComposer
{
    public function __construct(protected ShopContext $shopContext) {}

    public function compose(View $view): void
    {
        if (! $this->shopContext->resolved()) {
            return;
        }

        $view->with('shop', $this->shopContext->get());
    }
}
