<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Services\ProductCsvImporter;
use App\Support\ShopContext;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('importCsv')
                ->label('Import CSV')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->form([
                    FileUpload::make('file')
                        ->label('CSV file')
                        ->acceptedFileTypes(['text/csv', 'text/plain', 'application/vnd.ms-excel'])
                        ->maxSize(5120)
                        ->required()
                        ->storeFiles(false),
                ])
                ->action(function (array $data): void {
                    $upload = $data['file'];
                    $path = is_object($upload) && method_exists($upload, 'getRealPath')
                        ? $upload->getRealPath()
                        : (is_string($upload) ? $upload : null);

                    if (! is_string($path) || ! is_readable($path)) {
                        Notification::make()->title('Invalid file')->danger()->send();

                        return;
                    }

                    $shop = app(ShopContext::class)->shop();
                    $result = app(ProductCsvImporter::class)->import($shop, $path);

                    $message = sprintf(
                        'Created %d, updated %d, skipped %d.',
                        $result['created'],
                        $result['updated'],
                        $result['skipped'],
                    );

                    if ($result['errors'] !== []) {
                        Notification::make()
                            ->title('Import finished with issues')
                            ->body($message.' '.implode(' ', array_slice($result['errors'], 0, 3)))
                            ->warning()
                            ->send();
                    } else {
                        Notification::make()->title('Import complete')->body($message)->success()->send();
                    }
                })
                ->modalDescription('Columns: name, price (required). Optional: slug, sku, description, stock_quantity, compare_price, category, is_active, is_featured.'),
            CreateAction::make(),
        ];
    }
}
