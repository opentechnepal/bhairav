@props(['shop'])

@php
    $shipping = \App\Helpers\MoneyHelper::format($shop->shipping_flat_rate);
    $items = [
        ['text' => 'New arrivals every week', 'badge' => 'NEW', 'tone' => 'new'],
        ['text' => "Flat shipping {$shipping} nationwide", 'badge' => null, 'tone' => null],
        ['text' => 'Pay with eSewa or Khalti', 'badge' => 'HOT', 'tone' => 'hot'],
        ['text' => 'Food, litter & everyday care', 'badge' => null, 'tone' => null],
        ['text' => 'Vet, boarding & training in Banepa', 'badge' => 'CARE', 'tone' => 'sale'],
    ];

    $line = collect($items)->map(function ($item) {
        $badge = filled($item['badge'] ?? null)
            ? '<span class="ticker-badge ticker-badge--'.e($item['tone']).'">'.e($item['badge']).'</span>'
            : '';

        return '<span class="deals-ticker-item">'.$badge.'<strong>•</strong> '.e($item['text']).'</span>';
    })->implode('');
@endphp

<div class="deals-ticker mb-8" aria-hidden="true">
    <div class="deals-ticker-track">
        {!! $line !!}
        {!! $line !!}
    </div>
</div>
