<?php

namespace App\Support;

use App\Helpers\MoneyHelper;
use App\Models\Order;

class OrderMailPresenter
{
    public function __construct(public Order $order) {}

    public function shopName(): string
    {
        return $this->order->shop?->name ?? config('app.name', 'Bhairav Pet Products');
    }

    public function primaryColor(): string
    {
        $color = $this->order->shop?->primary_color;

        return filled($color) ? $color : '#C8102E';
    }

    public function logoUrl(): ?string
    {
        return $this->order->shop?->logoUrl();
    }

    public function orderUrl(): string
    {
        return url(route('orders.show', $this->order, false));
    }

    public function supportEmail(): ?string
    {
        return $this->order->shop?->support_email;
    }

    public function supportPhone(): ?string
    {
        return $this->order->shop?->support_phone;
    }

    public function customerName(): string
    {
        return $this->order->customer_name ?: 'Customer';
    }

    public function formatMoney(float|string|null $amount): string
    {
        return MoneyHelper::format($amount);
    }

    /** @return array<string, mixed> */
    public function sharedViewData(): array
    {
        $this->order->loadMissing(['items', 'shop']);

        return [
            'order' => $this->order,
            'presenter' => $this,
            'shopName' => $this->shopName(),
            'primaryColor' => $this->primaryColor(),
            'logoUrl' => $this->logoUrl(),
            'orderUrl' => $this->orderUrl(),
            'supportEmail' => $this->supportEmail(),
            'supportPhone' => $this->supportPhone(),
            'customerName' => $this->customerName(),
        ];
    }
}
