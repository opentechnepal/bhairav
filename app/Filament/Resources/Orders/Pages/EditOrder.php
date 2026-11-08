<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Services\OrderService;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Auth;

class EditOrder extends EditRecord
{
    protected static string $resource = OrderResource::class;

    protected ?OrderStatus $statusBeforeSave = null;

    protected ?OrderStatus $pendingStatus = null;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->statusBeforeSave = $this->record->status;

        if (isset($data['status'])) {
            $this->pendingStatus = $data['status'] instanceof OrderStatus
                ? $data['status']
                : OrderStatus::from($data['status']);

            if ($this->pendingStatus !== $this->statusBeforeSave) {
                unset($data['status']);
            } else {
                $this->pendingStatus = null;
            }
        }

        return $data;
    }

    protected function afterSave(): void
    {
        if ($this->pendingStatus === null || $this->statusBeforeSave === $this->pendingStatus) {
            return;
        }

        app(OrderService::class)->updateStatus(
            $this->record->fresh(),
            $this->pendingStatus->value,
            note: null,
            changedBy: Auth::user(),
        );
    }
}
