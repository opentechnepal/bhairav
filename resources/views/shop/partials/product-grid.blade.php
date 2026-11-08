<div id="product-grid" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5 lg:gap-7">
    @forelse($products as $product)
        @include('partials.product-card', ['product' => $product])
    @empty
        <div class="col-span-full card p-10 sm:p-14 text-center">
            <div class="mx-auto w-14 h-14 rounded-full bg-gray-100 flex items-center justify-center text-2xl mb-4" aria-hidden="true">🔍</div>
            <h2 class="text-lg font-semibold text-gray-900">No products found</h2>
            <p class="mt-2 text-gray-500 max-w-md mx-auto">
                Try a different search, fewer filters, or browse a category.
            </p>
            <a href="{{ route('products.index') }}" class="inline-flex mt-6 btn-primary px-5 py-2.5 rounded-xl text-sm font-medium">
                Clear filters
            </a>
        </div>
    @endforelse
</div>

@if($products->hasPages())
    <div class="mt-8 flex justify-center catalog-pagination">
        {{ $products->withQueryString()->links() }}
    </div>
@endif
