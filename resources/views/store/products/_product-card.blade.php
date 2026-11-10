<div class="card overflow-hidden flex flex-col h-full">
    <div class="relative h-48 sm:h-60">
        <img
            src="{{ $product->primaryImage->url ?? asset('images/placeholder-product.png') }}"
            alt="{{ $product->name }}"
            class="w-full h-full object-cover"
        >
        @if($product->is_featured)
            <span class="absolute top-2 left-2 bg-[var(--color-primary)] text-white text-xs font-semibold px-2 py-1 rounded-full shadow-sm">
                Featured
            </span>
        @endif
        @if($product->is_on_sale)
            <span class="absolute top-2 right-2 bg-red-500 text-white text-xs font-semibold px-2 py-1 rounded-full shadow-sm">
                Sale
            </span>
        @endif
    </div>

    <div class="p-4 flex-1 flex flex-col">
        <h3 class="font-semibold text-sm text-stone-900 mb-1 line-clamp-2">
            {{ $product->name }}
        </h3>

        <div class="flex items-center gap-1 text-xs text-stone-500 mb-2">
            <svg class="h-3 w-3" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.54-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
            <span>{{ $product->rating_average ?? '4.8' }}</span>
            <span>({{ $product->rating_count ?? '127' }})</span>
        </div>

        <div class="flex items-center gap-1 text-xs text-stone-500 mb-2">
            <span class="text-stone-700">{{ $product->variety_count }} varieties available</span>
        </div>

        <div class="flex items-center gap-1 mb-4">
            <span class="text-lg font-semibold text-stone-900">
                {{ number_format($product->min_price, 0, '.', ',') }} NPR
            </span>
        </div>

        <div class="flex items-center gap-2 mb-3">
            @foreach($product->variant_attributes as $attribute)
                <span class="text-xs text-stone-600 px-1.5 py-0.5 bg-stone-100 rounded">
                    {{ $attribute->name }}
                </span>
            @endforeach
        </div>

        <div class="flex gap-2 mt-auto">
            <button
                type="button"
                class="flex-1 btn-primary py-2 text-sm font-medium rounded-lg"
                x-data="{ variantOpen: false }"
                @click="variantOpen = !variantOpen"
                @keydown.escape.window="variantOpen = false"
                aria-haspopup="true"
                aria-expanded="false"
            >
                Select Variants
                <svg class="ml-1 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
            </button>

            <button
                type="button"
                class="p-2.5 text-stone-500 hover:text-stone-700 transition-colors"
                x-data="{ quantity: 1 }"
                @click.prevent="
                    // Handle cart add with variant selection
                    const variantData = {
                        id: '{{ $product->variants->first()->id ?? '' }}',
                        name: '{{ $product->name }}',
                        price: {{ $product->min_price }},
                        quantity: quantity
                    };
                    // Simulate API call
                    htmx.trigger(document.body, 'cart:updated', {variant: variantData});
                "
                aria-label="Add to cart"
            >
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                </svg>
            </button>
        </div>

        <!-- Variant Selection Modal -->
        <div
            x-show="variantOpen"
            x-cloak
            class="fixed inset-0 z-50 bg-gray-900/50 flex items-center justify-center p-4"
            @click.away="variantOpen = false"
        >
            <div class="bg-white rounded-xl max-w-md w-full max-h-[90vh] overflow-y-auto shadow-xl">
                <div class="p-4 border-b border-stone-100">
                    <div class="flex items-center justify-between">
                        <h3 class="font-semibold text-stone-900">Select Variants</h3>
                        <button
                            type="button"
                            @click="variantOpen = false"
                            class="text-stone-500 hover:text-stone-700"
                            aria-label="Close"
                        >
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="p-4">
                    <div class="space-y-4">
                        @foreach($product->variant_attributes as $attribute)
                            <div>
                                <label class="text-sm font-medium text-stone-700 mb-2 block">
                                    {{ $attribute->name }}
                                </label>
                                <div class="grid grid-cols-2 gap-2">
                                    @foreach($attribute->values as $value)
                                        <button
                                            type="button"
                                            class="border border-stone-200 px-3 py-2 text-sm font-medium rounded-lg hover:border-[var(--color-primary)] text-stone-700 hover:text-[var(--color-primary)] transition-colors"
                                            @click="
                                                // Store selected values
                                                $store.variantSelection = {
                                                    {{ $attribute->name }}: '{{ $value->value }}'
                                                };
                                                // Update display
                                                $dispatch('variant:selected', {attribute: '{{ $attribute->name }}', value: '{{ $value->value }}' });
                                            "
                                            aria-pressed="false"
                                        >
                                            {{ $value->value }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-6">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-sm font-medium text-stone-700">Quantity:</span>
                            <div class="flex items-center border border-stone-200 rounded-lg overflow-hidden">
                                <button
                                    type="button"
                                    class="h-8 w-8 text-stone-600 hover:bg-stone-100 flex items-center justify-center"
                                    @click="quantity = Math.max(1, quantity - 1)"
                                >
                                    -
                                </button>
                                <span class="h-8 w-12 text-center text-sm font-medium text-stone-700 bg-white">{{ $product->min_price }}</span>
                                <button
                                    type="button"
                                    class="h-8 w-8 text-stone-600 hover:bg-stone-100 flex items-center justify-center"
                                    @click="quantity = Math.max(1, quantity + 1)"
                                >
                                    +
                                </button>
                            </div>
                        </div>

                        <div class="flex gap-2 mt-4">
                            <button
                                type="button"
                                class="flex-1 btn-primary py-2.5 text-sm font-medium rounded-lg"
                                @click="
                                    // Finalize add to cart
                                    htmx.trigger(document.body, 'cart:updated', {
                                        variant: {
                                            id: '{{ $product->variants->first()->id ?? '' }}',
                                            name: '{{ $product->name }}',
                                            price: {{ $product->min_price }},
                                            quantity: quantity
                                        }
                                    });
                                    variantOpen = false;
                                "
                            >
                                Add to Cart
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>