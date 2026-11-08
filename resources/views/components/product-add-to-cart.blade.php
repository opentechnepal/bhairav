@props([
    'product',
    'formClass' => '',
    'legacy' => false,
])

@php
    $shop = $shop ?? app(\App\Support\ShopContext::class)->shop();
    $variants = $product->activeVariants();
    $hasVariants = $variants->isNotEmpty();
    $defaultVariant = $product->defaultPurchasableVariant();
    $canAdd = $product->inStock() && (! $hasVariants || $defaultVariant?->inStock());
@endphp

@if($shop->checkoutEnabled())
    <form action="{{ route('cart.store') }}" method="POST"
          hx-post="{{ route('cart.store') }}"
          hx-swap="none"
          data-cart-inline="true"
          @if(filled($formClass)) class="{{ $formClass }}" @endif
          onclick="event.stopPropagation()">
        @csrf
        <input type="hidden" name="product_id" value="{{ $product->id }}">
        <input type="hidden" name="quantity" value="1">

        @if($hasVariants)
            @if($variants->count() === 1 && $defaultVariant)
                <input type="hidden" name="variant_id" value="{{ $defaultVariant->id }}">
            @else
                <label for="variant-{{ $product->id }}" class="sr-only">Option</label>
                <select name="variant_id"
                        id="variant-{{ $product->id }}"
                        class="{{ $legacy ? 'mb-3 w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900' : 'mb-3 w-full rounded-lg border border-stone-200 bg-white px-3 py-2 text-sm text-stone-900' }}"
                        required
                        @disabled(! $canAdd)>
                    @foreach($variants as $variant)
                        <option value="{{ $variant->id }}"
                                @selected($defaultVariant?->id === $variant->id)
                                @disabled(! $variant->inStock())>
                            {{ $variant->name }}
                            @if($shop->showsPrices())
                                — @npr($variant->effectivePrice())
                            @endif
                            @if(! $variant->inStock())
                                (sold out)
                            @endif
                        </option>
                    @endforeach
                </select>
            @endif
        @endif

        @if($legacy)
            <button type="submit" class="product-card-cta add-btn" @disabled(! $canAdd)>
                {{ $canAdd ? 'Add to cart' : 'Unavailable' }}
            </button>
        @else
            <x-button type="submit" variant="primary" size="sm" class="w-full add-btn" :disabled="!$canAdd">
                {{ $canAdd ? 'Add to cart' : 'Out of stock' }}
            </x-button>
        @endif
    </form>
@else
    @if($legacy)
        <a href="{{ route('products.show', $product->slug) }}" class="product-card-cta mt-auto pt-4 inline-flex">
            View details
        </a>
    @else
        <x-button variant="secondary" size="sm" class="w-full" :href="route('products.show', $product->slug)" tag="a">
            View details
        </x-button>
    @endif
@endif
