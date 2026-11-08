@if($relatedProducts->isNotEmpty())
    <section class="mt-16">
        <h2 class="section-title mb-6">You may also like</h2>
        <div class="related-products-scroll flex gap-5 overflow-x-auto pb-4 scrollbar-hide -mx-4 px-4 sm:mx-0 sm:px-0">
            @foreach($relatedProducts as $related)
                <div class="w-56 shrink-0 sm:w-64">
                    <x-product-card :product="$related" />
                </div>
            @endforeach
        </div>
    </section>
@endif
