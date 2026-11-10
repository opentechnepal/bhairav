@php
    use App\Helpers\MoneyHelper;

    $variantPrice = (float) $variant->finalPrice();
    $variantCompare = (float) ($product->compare_price ?? 0);
    $variantSavings = $variantCompare > $variantPrice ? $variantCompare - $variantPrice : 0;
@endphp
<div id="variant-info">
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
    <p @class(['product-card-stock mt-3', 'product-card-stock--out' => ! $variant->inStock()])>
        <span class="product-card-stock-dot" aria-hidden="true"></span>
        {{ $variant->inStock() ? __('In stock') : __('Out of stock') }}
        @if($product->track_stock && $variant->inStock())
            <span class="store-text-muted">({{ $variant->stock_quantity }} {{ __('available') }})</span>
        @endif
    </p>
</div>
