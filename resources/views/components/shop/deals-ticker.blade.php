@props(['shop'])

@php
    $shipping = \App\Helpers\MoneyHelper::format($shop->shipping_flat_rate);
    $items = [
        ['text' => __('Fresh stock every week'), 'badge' => 'FRESH', 'tone' => 'new'],
        ['text' => __('Flat shipping :amount across Nepal', ['amount' => $shipping]), 'badge' => null, 'tone' => null],
        ['text' => __('Pay with eSewa, Khalti or COD'), 'badge' => 'NEPAL', 'tone' => 'hot'],
        ['text' => __('Food, treats, litter & everyday care'), 'badge' => null, 'tone' => null],
        ['text' => __('Trusted pet store in Banepa, Kavre'), 'badge' => 'CARE', 'tone' => 'sale'],
    ];

    $line = collect($items)->map(function ($item) {
        $badge = filled($item['badge'] ?? null)
            ? '<span class="ticker-badge ticker-badge--'.e($item['tone']).'">'.e($item['badge']).'</span>'
            : '';

        return '<span class="deals-ticker-item">'.$badge.'<span aria-hidden="true">•</span> '.e($item['text']).'</span>';
    })->implode('');
@endphp

<div class="deals-ticker mb-8 scrollbar-hide" aria-hidden="true">
    <div class="deals-ticker-track scrollbar-hide">
        {!! $line !!}
    </div>
</div>
