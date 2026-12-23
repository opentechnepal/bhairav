<div id="product-grid-wrapper">
    <div id="product-grid" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5 lg:gap-7">
        @forelse($products as $product)
            @include('partials.product-card', ['product' => $product])
        @empty
            <div class="col-span-full card p-10 sm:p-14 text-center">
                <div class="mx-auto flex h-24 w-24 items-center justify-center rounded-full" style="background: var(--shop-surface-muted)" aria-hidden="true">
                    <img src="{{ asset('images/bhairav-mark.svg') }}" alt="" class="h-12 w-12 opacity-[0.08]">
                </div>
                <h2 class="text-lg font-semibold store-text">No products found</h2>
                <p class="mt-2 store-text-muted max-w-md mx-auto">
                    Try a different search, fewer filters, or browse a category.
                </p>
                <a href="{{ route('products.index') }}" class="inline-flex mt-6 btn-primary px-5 py-2.5 rounded-[10px] text-sm font-medium">
                    Clear filters
                </a>
            </div>
        @endforelse
    </div>

    @if($products->hasPages())
        {{ $products->withQueryString()->links('shop.partials.pagination') }}
    @endif
</div>
