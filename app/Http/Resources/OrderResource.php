<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $data = [
            'uuid' => $this->uuid,
            'order_number' => $this->order_number,
            'status' => $this->status->value,
            'status_label' => $this->status->customerLabel(),
            'payment_status' => $this->payment_status?->value,
            'payment_status_label' => $this->payment_status?->getLabel(),
            'payment_method' => $this->payment_method ?? $this->payment_gateway,
            'subtotal' => (float) $this->subtotal,
            'discount_amount' => (float) ($this->discount_amount ?? 0),
            'shipping_amount' => (float) $this->shipping_amount,
            'tax_amount' => (float) ($this->tax_amount ?? 0),
            'total' => (float) $this->total,
            'notes' => $this->notes,
            'created_at' => $this->created_at?->toIso8601String(),
            'is_cancellable' => $this->canBeCancelledByCustomer(),
            'can_pay_online' => $this->canPayOnline(),
            'can_view_payment_instructions' => $this->canViewPaymentInstructions(),
            'has_failed_payment' => $this->hasFailedPayment(),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($item) => [
                'product_name' => $item->product_name,
                'variant_name' => $item->variant_label ?? $item->variant_name,
                'sku' => $item->sku,
                'quantity' => (int) $item->quantity,
                'unit_price' => (float) $item->unit_price,
                'subtotal' => (float) ($item->subtotal ?? $item->line_total),
            ])),
            'payment' => $this->whenLoaded('payment', fn () => [
                'status' => $this->payment->status->value,
                'gateway' => $this->payment->gateway,
                'transaction_ref' => $this->payment->transaction_ref,
            ]),
            'status_history' => $this->whenLoaded('statusHistory', fn () => $this->statusHistory->map(fn ($entry) => [
                'status' => $entry->status->value,
                'note' => $entry->note,
                'changed_by' => $entry->changedByUser?->name,
                'created_at' => $entry->created_at?->toIso8601String(),
            ])),
        ];

        if ($request->user() && $this->resource->belongsToUser($request->user())) {
            $data['shipping_address'] = $this->shipping_address ?? [
                'province' => $this->shipping_province,
                'district' => $this->shipping_district,
                'municipality' => $this->shipping_municipality,
                'ward' => $this->shipping_ward,
                'street' => $this->shipping_street,
            ];
            $data['billing_address'] = $this->billing_address;
        }

        return $data;
    }
}
