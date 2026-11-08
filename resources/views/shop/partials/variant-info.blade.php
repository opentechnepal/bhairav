@php use App\Helpers\MoneyHelper; @endphp
<div id="variant-info">
    <p class="text-3xl font-bold text-shop-primary">@npr($variant->finalPrice())</p>
    @if($product->compare_price && (float) $product->compare_price > (float) $variant->finalPrice())
        <p class="text-lg store-text-muted line-through mt-1">@npr($product->compare_price)</p>
    @endif
    <p class="mt-3 text-sm {{ $variant->inStock() ? 'stock-in' : 'stock-out' }}">
        {{ $variant->inStock() ? 'In stock' : 'Out of stock' }}
        @if($product->track_stock && $variant->inStock())
            <span class="store-text-muted">({{ $variant->stock_quantity }} available)</span>
        @endif
    </p>
</div>
