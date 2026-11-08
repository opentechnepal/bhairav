<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Services\OrderInvoiceService;
use App\Services\OrderService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('updateStatus')
                ->label('Update status')
                ->icon(Heroicon::OutlinedArrowPath)
                ->form([
                    Select::make('status')
                        ->options(OrderStatus::class)
                        ->required(),
                    Textarea::make('note')
                        ->label('Note (visible in history)')
                        ->rows(2),
                ])
                ->action(function (array $data) {
                    try {
                        app(OrderService::class)->updateStatus(
                            $this->record,
                            $data['status'],
                            $data['note'] ?? null,
                            auth()->user(),
                        );
                        Notification::make()->title('Status updated')->success()->send();
                        $this->refreshFormData(['status', 'payment_status', 'shipped_at', 'delivered_at', 'cancelled_at']);
                    } catch (\Throwable $e) {
                        Notification::make()->title($e->getMessage())->danger()->send();
                    }
                }),
            Action::make('addAdminNote')
                ->label('Add admin note')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->form([
                    Textarea::make('note')->required()->rows(3),
                ])
                ->action(function (array $data) {
                    app(OrderService::class)->addAdminNote($this->record, $data['note']);
                    Notification::make()->title('Admin note added')->success()->send();
                    $this->refreshFormData(['admin_notes']);
                }),
            Action::make('printInvoice')
                ->label('Print invoice')
                ->icon(Heroicon::OutlinedDocumentArrowDown)
                ->action(function () {
                    $pdf = app(OrderInvoiceService::class)->generatePdf($this->record);

                    return response()->streamDownload(
                        fn () => print ($pdf->output()),
                        'invoice-'.$this->record->order_number.'.pdf',
                    );
                }),
            Action::make('edit')
                ->url(fn () => OrderResource::getUrl('edit', ['record' => $this->record])),
        ];
    }
}
