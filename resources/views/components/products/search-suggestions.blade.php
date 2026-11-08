@if($products->isNotEmpty())
    <ul class="search-suggest-list" role="listbox" aria-label="Search suggestions">
        @foreach($products as $product)
            <li role="option">
                <a href="{{ route('products.show', $product->slug) }}" class="search-suggest-item">
                    <img src="{{ $product->imageUrl() }}" alt="" class="search-suggest-thumb" loading="lazy">
                    <span class="search-suggest-body">
                        <span class="search-suggest-name">{{ $product->name }}</span>
                        @if($product->category)
                            <span class="search-suggest-meta">{{ $product->category->name }}</span>
                        @endif
                    </span>
                    <span class="search-suggest-price">@npr($product->price)</span>
                </a>
            </li>
        @endforeach
        <li class="search-suggest-footer">
            <a href="{{ route('products.index', ['q' => $q ?? '']) }}" class="search-suggest-view-all">
                View all results
            </a>
        </li>
    </ul>
@endif
