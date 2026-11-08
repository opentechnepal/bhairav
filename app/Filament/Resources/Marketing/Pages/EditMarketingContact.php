<?php

namespace App\Filament\Resources\Marketing\Pages;

use App\Filament\Resources\Marketing\MarketingContactResource;
use Filament\Resources\Pages\EditRecord;

class EditMarketingContact extends EditRecord
{
    protected static string $resource = MarketingContactResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (array_key_exists('subscribed', $data)) {
            if (! $data['subscribed']) {
                $data['unsubscribed_at'] = now();
            } elseif ($this->record->unsubscribed_at) {
                $data['unsubscribed_at'] = null;
            }
        }

        return $data;
    }
}
