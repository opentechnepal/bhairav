<?php

namespace App\Support;

use App\Models\Shop;

class ShopContext
{
    protected ?Shop $shop = null;

    public function __construct(protected ShopResolver $shopResolver) {}

    public function set(Shop $shop): void
    {
        $this->shop = $shop;
    }

    public function get(): Shop
    {
        if (! $this->shop) {
            $this->shop = $this->shopResolver->resolveDefault();
        }

        return $this->shop;
    }

    public function shop(): Shop
    {
        return $this->get();
    }

    public function id(): int
    {
        return $this->get()->id;
    }

    public function resolved(): bool
    {
        return $this->shop !== null;
    }
}
