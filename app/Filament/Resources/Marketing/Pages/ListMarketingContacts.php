<?php

namespace App\Filament\Resources\Marketing\Pages;

use App\Enums\MarketingContactSource;
use App\Filament\Resources\Marketing\MarketingContactResource;
use App\Services\MarketingContactService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Storage;

class ListMarketingContacts extends ListRecords
{
    protected static string $resource = MarketingContactResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
            Action::make('importCsv')
                ->label('Import CSV')
                ->icon('heroicon-o-arrow-up-tray')
                ->form([
                    FileUpload::make('file')
                        ->label('CSV file')
                        ->acceptedFileTypes(['text/csv', 'text/plain', 'application/vnd.ms-excel'])
                        ->maxSize(5120)
                        ->required(),
                ])
                ->action(function (array $data, MarketingContactService $service): void {
                    $contents = Storage::get($data['file']) ?? '';
                    $result = $service->importRows(
                        $service->parseCsv($contents)->all(),
                        MarketingContactSource::Import,
                    );

                    Notification::make()
                        ->title('Import complete')
                        ->body("Imported {$result['imported']}, skipped {$result['skipped']} (duplicates or invalid).")
                        ->success()
                        ->send();
                }),
            Action::make('pasteEmails')
                ->label('Paste emails')
                ->icon('heroicon-o-clipboard-document')
                ->form([
                    Textarea::make('emails')
                        ->label('Emails (one per line or comma-separated)')
                        ->rows(8)
                        ->required(),
                ])
                ->action(function (array $data, MarketingContactService $service): void {
                    $rows = $service->parseBulkEmails($data['emails'])->all();
                    $result = $service->importRows($rows, MarketingContactSource::Import);

                    Notification::make()
                        ->title('Import complete')
                        ->body("Imported {$result['imported']}, skipped {$result['skipped']} (duplicates or invalid).")
                        ->success()
                        ->send();
                }),
        ];
    }
}
