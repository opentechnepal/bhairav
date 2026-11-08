<?php

namespace App\Notifications;

use App\Models\Order;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class AdminOrderAlertNotification extends Notification
{
    public function __construct(
        public string $title,
        public string $body,
        public string $icon,
        public string $color,
        public Order $order,
    ) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        return FilamentNotification::make()
            ->title($this->title)
            ->body($this->body)
            ->icon($this->icon)
            ->color($this->color)
            ->actions([
                Action::make('view')
                    ->label('View order')
                    ->url($this->adminOrderViewUrl())
                    ->markAsRead(),
            ])
            ->getDatabaseMessage();
    }

    /**
     * Always use APP_URL so API/mobile requests (e.g. Android emulator 10.0.2.2)
     * do not bake the wrong host into persisted Filament notification links.
     */
    protected function adminOrderViewUrl(): string
    {
        $rootUrl = rtrim((string) config('app.url'), '/');
        $scheme = parse_url($rootUrl, PHP_URL_SCHEME) ?: 'https';

        URL::forceRootUrl($rootUrl);
        URL::forceScheme($scheme);

        try {
            return route('filament.admin.resources.orders.view', [
                'record' => $this->order->order_number,
            ], absolute: true);
        } finally {
            URL::forceRootUrl(null);
            URL::forceScheme(null);
        }
    }
}
