<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Helpers\MoneyHelper;
use App\Models\Order;
use App\Models\User;
use App\Notifications\AdminOrderAlertNotification;
use Illuminate\Support\Collection;

class AdminPanelNotificationService
{
    public function notifyNewOrder(Order $order): void
    {
        $order->loadMissing(['shop']);

        $paymentLabel = $this->paymentMethodLabel($order);

        $this->notifyShopStaff($order, new AdminOrderAlertNotification(
            title: 'New order '.$order->order_number,
            body: collect([
                $order->customer_name,
                MoneyHelper::format($order->total),
                $paymentLabel,
            ])->filter()->implode(' · '),
            icon: 'heroicon-o-shopping-bag',
            color: 'success',
            order: $order,
        ));
    }

    public function notifyOrderCancelled(Order $order, ?string $reason = null): void
    {
        $order->loadMissing(['shop']);

        $body = collect([
            $order->customer_name,
            MoneyHelper::format($order->total),
            filled($reason) ? 'Reason: '.$reason : null,
        ])->filter()->implode(' · ');

        $this->notifyShopStaff($order, new AdminOrderAlertNotification(
            title: 'Order cancelled — '.$order->order_number,
            body: $body,
            icon: 'heroicon-o-x-circle',
            color: 'danger',
            order: $order,
        ));
    }

    public function notifyPaymentReceived(Order $order): void
    {
        $order->loadMissing(['shop']);

        $gateway = $this->paymentMethodLabel($order);

        $this->notifyShopStaff($order, new AdminOrderAlertNotification(
            title: 'Payment received — '.$order->order_number,
            body: collect([
                $order->customer_name,
                MoneyHelper::format($order->total),
                $gateway,
            ])->filter()->implode(' · '),
            icon: 'heroicon-o-banknotes',
            color: 'success',
            order: $order,
        ));
    }

    public function shouldNotifyStatusChange(Order $order, OrderStatus $previousStatus, ?string $note, ?User $changedBy): bool
    {
        if ($changedBy !== null && $this->isShopStaff($changedBy, (int) $order->shop_id)) {
            return false;
        }

        if ($order->status === OrderStatus::Cancelled) {
            return true;
        }

        return $note === 'Payment received';
    }

    public function isShopStaff(User $user, int $shopId): bool
    {
        if ($user->isAdmin() || $user->hasRole('super_admin')) {
            return true;
        }

        return $user->shops()
            ->where('shops.id', $shopId)
            ->whereIn('shop_users.role', ['super_admin', 'merchant'])
            ->exists();
    }

    /**
     * @return Collection<int, User>
     */
    public function staffForShop(int $shopId): Collection
    {
        return User::query()
            ->where(function ($query) use ($shopId): void {
                $query->where('is_admin', true)
                    ->orWhereHas('roles', fn ($roles) => $roles->where('name', 'super_admin'))
                    ->orWhereHas('shops', fn ($shops) => $shops
                        ->where('shops.id', $shopId)
                        ->whereIn('shop_users.role', ['super_admin', 'merchant']));
            })
            ->get()
            ->filter(fn (User $user): bool => $user->isAdmin() || $user->hasAnyRole(['super_admin', 'merchant']))
            ->unique('id')
            ->values();
    }

    protected function notifyShopStaff(Order $order, AdminOrderAlertNotification $notification): void
    {
        $recipients = $this->staffForShop((int) $order->shop_id);

        if ($recipients->isEmpty()) {
            return;
        }

        foreach ($recipients as $recipient) {
            $recipient->notify($notification);
        }
    }

    protected function paymentMethodLabel(Order $order): string
    {
        $method = $order->payment_method ?? $order->payment_gateway ?? 'unknown';

        return match ($method) {
            'esewa' => 'eSewa',
            'khalti' => 'Khalti',
            'cod', 'cash_on_delivery' => 'Cash on delivery',
            'manual', 'bank_transfer' => 'Bank transfer / QR',
            default => str_replace('_', ' ', ucfirst((string) $method)),
        };
    }
}
