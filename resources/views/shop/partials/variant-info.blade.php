@php
    use App\Helpers\MoneyHelper;

    $shop = $shop ?? app(\App\Support\ShopContext::class)->shop();
    $variantPrice = (float) $variant->finalPrice();
    $variantCompare = (float) ($product->compare_price ?? 0);
    $variantSavings = $variantCompare > $variantPrice ? $variantCompare - $variantPrice : 0;
@endphp
<div id="variant-info" data-in-stock="{{ $variant->inStock() ? '1' : '0' }}" data-variant-id="{{ $variant->id }}">
    <div class="product-price-panel">
    @if($shop->showsPrices())
        <div class="product-card-price product-detail-price">
            @if($variantSavings > 0)
                <span class="product-card-price-sale">@npr($variant->finalPrice())</span>
                <span class="product-card-price-compare">@npr($product->compare_price)</span>
            @else
                <span class="product-card-price-regular">@npr($variant->finalPrice())</span>
            @endif
        </div>
        @if($variantSavings > 0)
            <p class="product-card-save">{{ __('Save') }} {{ MoneyHelper::formatCompact($variantSavings) }}</p>
        @endif
    @else
        <p class="product-card-save">{{ __('Price on request') }}</p>
    @endif
    <p @class(['product-card-stock mt-3', 'product-card-stock--out' => ! $variant->inStock()])>
        <span class="product-card-stock-dot" aria-hidden="true"></span>
        {{ $variant->inStock() ? __('In stock') : __('Out of stock') }}
        @if($product->track_stock && $variant->inStock())
            <span class="store-text-muted">({{ $variant->stock_quantity }} {{ __('available') }})</span>
        @endif
    </p>
    <div class="mt-3 flex flex-wrap gap-2 text-xs">
        <span class="info-chip">
            <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 00-10.026 0 1.106 1.106 0 00-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12"/>
            </svg>
            1–2 days in Kathmandu Valley
        </span>
        <span class="info-chip">2–5 days across Nepal</span>
        <span class="info-chip">Cash on delivery available</span>
    </div>
    </div>
</div>
