<?php

namespace App\Filament\Resources\Marketing\Pages;

use App\Enums\MarketingCampaignStatus;
use App\Filament\Resources\Marketing\MarketingCampaignResource;
use App\Services\MarketingCampaignService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\View\View;

class EditMarketingCampaign extends EditRecord
{
    protected static string $resource = MarketingCampaignResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('preview')
                ->label('Preview')
                ->icon('heroicon-o-eye')
                ->modalContent(fn (): View => view('filament.pages.marketing-campaign-preview', [
                    'campaign' => $this->record->load('shop'),
                ]))
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Close'),
            Action::make('prepareRecipients')
                ->label('Prepare recipients')
                ->icon('heroicon-o-user-group')
                ->requiresConfirmation()
                ->visible(fn () => $this->record->isDraft())
                ->action(function (MarketingCampaignService $service): void {
                    $count = $service->prepareRecipients($this->record);

                    Notification::make()
                        ->title('Recipients prepared')
                        ->body("{$count} subscribed contacts queued.")
                        ->success()
                        ->send();

                    $this->refreshFormData(['recipient_count', 'status']);
                }),
            Action::make('send')
                ->label('Send campaign')
                ->icon('heroicon-o-paper-airplane')
                ->color('success')
                ->requiresConfirmation()
                ->modalDescription('Sends synchronously to all subscribed contacts. Large lists may take a few minutes.')
                ->visible(fn () => in_array($this->record->status, [MarketingCampaignStatus::Draft, MarketingCampaignStatus::Sending], true))
                ->action(function (MarketingCampaignService $service): void {
                    if ($this->record->recipient_count === 0) {
                        $service->prepareRecipients($this->record);
                    }

                    $result = $service->send($this->record->fresh());

                    Notification::make()
                        ->title('Campaign sent')
                        ->body("Sent: {$result['sent']}, failed: {$result['failed']}.")
                        ->success()
                        ->send();

                    $this->record->refresh();
                }),
        ];
    }
}
