@extends('store.layout')

@push('structured-data')
@php
    $productStructuredData = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'Product',
                'name' => $product->name,
                'description' => $seo->description,
                'image' => $product->displayImageUrl() ?? asset('images/bhairav-logo.svg'),
                'sku' => $product->sku,
                'offers' => [
                    '@type' => 'Offer',
                    'url' => route('products.show', $product->slug),
                    'priceCurrency' => config('shop.currency', 'NPR'),
                    'price' => (string) $product->price,
                    'availability' => $product->inStock()
                        ? 'https://schema.org/InStock'
                        : 'https://schema.org/OutOfStock',
                ],
            ],
        ],
    ];
@endphp
<script type="application/ld+json">
{!! json_encode($productStructuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) !!}
</script>
@endpush

@php
    use App\Helpers\MoneyHelper;

    $images = $product->images
        ->filter(fn ($image) => ! (str_starts_with($image->path, 'products/') && str_ends_with($image->path, '.svg')))
        ->sortByDesc('is_primary')
        ->sortBy('sort_order')
        ->values();

    $detailPrice = (float) $product->price;
    $detailCompare = (float) ($product->compare_price ?? 0);
    $detailSavings = $detailCompare > $detailPrice ? $detailCompare - $detailPrice : 0;
@endphp

@section('title', $product->name.' - '.$shop->name)

@section('content')
<nav class="product-crumbs text-sm store-text-muted mb-6">
    <a href="{{ route('home') }}" class="hover:text-shop-primary">Home</a>
    <span class="mx-2">/</span>
    <a href="{{ route('products.index') }}" class="hover:text-shop-primary">Shop</a>
    @if($product->category)
        <span class="mx-2">/</span>
        <a href="{{ route('products.index', ['category' => $product->category->slug]) }}" class="hover:text-shop-primary">{{ $product->category->name }}</a>
    @endif
</nav>

<div class="grid md:grid-cols-2 gap-10" data-product-detail>
    {{-- Product media: real gallery, or a designed crest empty state. --}}
    <div class="product-gallery">
        @if($images->isNotEmpty())
            @foreach($images as $index => $image)
                <input type="radio" name="gallery" id="gallery-{{ $index }}" class="gallery-radio hidden" @checked($index === 0)>
            @endforeach

            <div class="relative aspect-square overflow-hidden mb-3 product-gallery-main" data-fly-source>
                <div class="relative w-full h-full overflow-hidden rounded-[20px]">
                    @foreach($images as $index => $image)
                        <label for="gallery-{{ $index }}" class="gallery-slide absolute inset-0 cursor-zoom-in">
                            <img
                                src="{{ asset('storage/'.$image->path) }}"
                                alt="{{ $image->alt_text ?? $product->name }}"
                                class="w-full h-full object-cover"
                            >
                        </label>
                    @endforeach
                </div>
            </div>

            @if($images->count() > 1)
                <div class="flex gap-2 overflow-x-auto gallery-thumbs pb-1">
                    @foreach($images as $index => $image)
                        <label for="gallery-{{ $index }}" class="shrink-0 w-16 h-16 rounded-lg overflow-hidden border-2 border-transparent cursor-pointer gallery-thumb">
                            <img
                                src="{{ asset('storage/'.$image->path) }}"
                                alt=""
                                class="w-full h-full object-cover"
                                loading="lazy"
                            >
                        </label>
                    @endforeach
                </div>
            @endif
        @else
            @php
                $galleryPet = match (true) {
                    str_contains(strtolower($product->category?->name ?? ''), 'dog') => 'dog',
                    str_contains(strtolower($product->category?->name ?? ''), 'cat') => 'cat',
                    str_contains(strtolower($product->category?->name ?? ''), 'bird') => 'bird',
                    str_contains(strtolower($product->category?->name ?? ''), 'fish'), str_contains(strtolower($product->category?->name ?? ''), 'aquarium') => 'fish',
                    default => 'paw',
                };
            @endphp
            <div class="relative flex aspect-square items-center justify-center overflow-hidden border fun-tint-{{ ($product->id % 4) + 1 }}"
                 style="border-color: var(--shop-border); border-radius: var(--r-card);">
                <span class="fun-pet fun-pet-{{ $galleryPet }}" style="width: 45%; height: 45%;" aria-hidden="true"></span>
            </div>
        @endif
    </div>

    <div>
        <h1 class="text-3xl font-semibold store-text">{{ $product->name }}</h1>
        @if($product->short_description)
            <p class="mt-2 store-text-muted">{{ $product->short_description }}</p>
        @endif

        <div class="mt-6" id="variant-info" data-in-stock="{{ $product->inStock() ? '1' : '0' }}">
            <div class="product-price-panel">
            @if($shop->showsPrices())
                <div class="product-card-price product-detail-price">
                    @if($detailSavings > 0)
                        <span class="product-card-price-sale">@npr($product->price)</span>
                        <span class="product-card-price-compare">@npr($product->compare_price)</span>
                    @else
                        <span class="product-card-price-regular">@npr($product->price)</span>
                    @endif
                </div>
                @if($detailSavings > 0)
                    <p class="product-card-save">{{ __('Save') }} {{ MoneyHelper::formatCompact($detailSavings) }}</p>
                @endif
            @else
                <p class="product-card-save">{{ __('Price on request') }}</p>
            @endif
            <p @class(['product-card-stock mt-3', 'product-card-stock--out' => ! $product->inStock()])>
                <span class="product-card-stock-dot" aria-hidden="true"></span>
                {{ $product->inStock() ? __('In stock') : __('Out of stock') }}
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

        @if($product->variants->isNotEmpty())
            @php
                $defaultVariant = $product->defaultPurchasableVariant();
                $defaultAttrValueIds = $defaultVariant
                    ? $defaultVariant->attributeValues->pluck('id')->all()
                    : [];
            @endphp
            <form class="mt-6 space-y-4" id="variant-picker">
                @if($attributeGroups->isNotEmpty())
                    @foreach($attributeGroups as $group)
                        <div data-attr-group="{{ $loop->index }}">
                            <p class="text-sm font-semibold store-text mb-2">{{ $group['name'] }}</p>
                            <div class="flex flex-wrap gap-2">
                                @foreach($group['values'] as $value)
                                    @php $isSelectedAttr = in_array($value->id, $defaultAttrValueIds, true); @endphp
                                    <button
                                        type="button"
                                        class="px-4 py-2 rounded-lg border store-border-subtle store-text-secondary text-sm font-medium hover:border-shop-primary transition variant-attr-btn {{ $isSelectedAttr ? 'border-shop-primary bg-shop-primary text-white' : '' }}"
                                        data-value-id="{{ $value->id }}"
                                        data-attr-group="{{ $loop->parent->index }}"
                                        aria-pressed="{{ $isSelectedAttr ? 'true' : 'false' }}"
                                    >
                                        {{ $value->value }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                @else
                    <div>
                        <p class="text-sm font-semibold store-text mb-2">Options</p>
                        <div class="flex flex-wrap gap-2">
                            @foreach($product->variants as $variant)
                                <button
                                    type="button"
                                    class="px-4 py-2 rounded-lg border store-border-subtle store-text-secondary text-sm font-medium hover:border-shop-primary transition variant-option-btn {{ $defaultVariant?->id === $variant->id ? 'border-shop-primary bg-shop-primary text-white' : '' }}"
                                    data-variant-id="{{ $variant->id }}"
                                    hx-get="{{ route('products.variant', $product->slug) }}?variant_id={{ $variant->id }}"
                                    hx-target="#variant-info"
                                    hx-swap="outerHTML"
                                    @disabled(!$variant->inStock())
                                >
                                    {{ $variant->name }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif
            </form>
        @endif

        @if($shop->checkoutEnabled())
            <form
                action="{{ route('cart.store') }}"
                method="POST"
                class="mt-8"
                id="product-add-to-cart-form"
                hx-post="{{ route('cart.store') }}"
                hx-swap="none"
                data-cart-inline="true"
            >
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                <input type="hidden" name="variant_id" id="cart-variant-id" value="{{ ($product->variants->isNotEmpty() ? $product->defaultPurchasableVariant()?->id : null) ?? '' }}">
                <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center">
                    <div class="qty-inline self-start sm:self-auto shrink-0" data-detail-qty>
                        <button type="button" data-qty-minus aria-label="Decrease quantity">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14"/></svg>
                        </button>
                        <input id="detail-qty-input" type="number" name="quantity" value="1" min="1" max="99" inputmode="numeric" aria-label="Quantity">
                        <button type="button" data-qty-plus aria-label="Increase quantity">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                        </button>
                    </div>
                    <div class="flex w-full flex-col gap-3 sm:w-auto sm:flex-1 sm:flex-row">
                        <button
                            type="submit"
                            id="add-to-cart-btn"
                            class="btn-primary px-7 py-3 rounded-[10px] font-semibold whitespace-nowrap sm:flex-1"
                            @disabled(!$product->inStock())
                        >
                            {{ $product->inStock() ? __('Add to cart') : __('Out of stock') }}
                        </button>
                        <button
                            type="button"
                            class="btn-secondary px-7 py-3 rounded-[10px] font-semibold whitespace-nowrap sm:flex-1"
                            data-buy-now-trigger
                            @disabled(! $product->inStock())
                        >
                            {{ __('Buy now') }}
                        </button>
                    </div>
                </div>
                @if($product->hasActiveVariants())
                    <p id="variant-required-hint" class="mt-2 text-sm stock-out hidden">Please select an option before adding to cart.</p>
                @endif
            </form>
        @else
            <x-shop.product-inquiry :product="$product" class="mt-8" />
        @endif

        <div class="mt-10 divide-y" style="border-color: var(--shop-border-subtle)">
            @if($product->description)
                <details class="group py-4" open>
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4">
                        <span class="text-base font-semibold" style="font-family: var(--shop-font-display); color: var(--shop-text)">Description</span>
                        <svg class="h-4 w-4 shrink-0 transition group-open:rotate-180 store-text-muted" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/>
                        </svg>
                    </summary>
                    <div class="store-prose mt-3 max-w-none">{!! nl2br(e($product->description)) !!}</div>
                </details>
            @endif

            @php
                $categorySignals = strtolower(implode(' ', array_filter([
                    $product->category?->slug,
                    $product->category?->name,
                    $product->category?->parent?->slug,
                    $product->category?->parent?->name,
                ])));
                $isFoodCategory = str_contains($categorySignals, 'food')
                    || str_contains($categorySignals, 'treat')
                    || str_contains($categorySignals, 'feed')
                    || str_contains($categorySignals, 'diet')
                    || str_contains($categorySignals, 'nutrition');
            @endphp

            <details class="group py-4">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-4">
                    <span class="text-base font-semibold" style="font-family: var(--shop-font-display); color: var(--shop-text)">{{ $isFoodCategory ? 'Feeding guide' : 'Care & usage guide' }}</span>
                    <svg class="h-4 w-4 shrink-0 transition group-open:rotate-180 store-text-muted" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/>
                    </svg>
                </summary>
                <div class="mt-3 text-sm leading-relaxed store-text-muted">
                    @if($isFoodCategory)
                        Feed according to your pet's weight, age and activity level. Introduce any new food gradually over
                        7 days, mixing it with the current diet. Keep fresh water available at all times. Ask our team
                        in Banepa if you are unsure about portions.
                    @else
                        Check sizing, seams, and attachments regularly and replace worn items promptly. Clean with
                        pet-safe mild soap and dry thoroughly—especially during Nepal's monsoon humidity. Store away
                        from direct sun or moisture, or reach out to our Banepa team for sizing and care tips.
                    @endif
                </div>
            </details>

            <details class="group py-4">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-4">
                    <span class="text-base font-semibold" style="font-family: var(--shop-font-display); color: var(--shop-text)">Shipping &amp; delivery</span>
                    <svg class="h-4 w-4 shrink-0 transition group-open:rotate-180 store-text-muted" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/>
                    </svg>
                </summary>
                <div class="mt-3 text-sm leading-relaxed store-text-muted">
                    We pack and dispatch from Banepa, Kavre. Kathmandu Valley orders usually arrive in 1–2 working
                    days; elsewhere in Nepal, 2–5 working days. Cash on delivery and online payment via eSewa or
                    Khalti are both available.
                </div>
            </details>
        </div>

        @if($product->tags->isNotEmpty())
            <div class="mt-6 flex flex-wrap gap-2">
                @foreach($product->tags as $tag)
                    <a href="{{ route('products.index', ['tag' => $tag->slug]) }}" class="text-xs px-3 py-1 rounded-full store-border-subtle border store-text-muted store-hover-surface transition">
                        {{ $tag->name }}
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</div>

@if(($related ?? collect())->isNotEmpty())
    <section class="mt-16" data-reveal>
        <div class="mb-6 flex items-center justify-between">
            <h2 class="section-title">You may also like</h2>
            @if($product->category)
                <a href="{{ route('products.index', ['category' => $product->category->slug]) }}" class="text-sm font-medium text-shop-primary hover:underline">
                    More {{ $product->category->name }}
                </a>
            @endif
        </div>
        <div class="grid grid-cols-2 gap-3 sm:gap-6 lg:grid-cols-4">
            @foreach($related as $relatedProduct)
                <x-product-card :product="$relatedProduct" :reveal-stagger="$loop->index" />
            @endforeach
        </div>
    </section>
@endif

@if($shop->checkoutEnabled())
    <div class="product-sticky-cart fixed inset-x-0 bottom-0 z-40 md:hidden" data-product-sticky-cart>
        <div class="border-t" style="border-color: var(--shop-border); background-color: var(--shop-surface)">
            <div class="mx-auto max-w-7xl flex items-center gap-3 px-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] pt-2.5">
                <button type="button" class="btn-primary h-12 flex-1 rounded-[10px] text-sm font-semibold" data-sticky-add @disabled(! $product->inStock())>
                    {{ __('Add to cart') }}
                </button>
                <button type="button" class="btn-secondary h-12 flex-1 rounded-[10px] text-sm font-semibold" data-buy-now-trigger @disabled(! $product->inStock())>
                    {{ __('Buy now') }}
                </button>
            </div>
        </div>
    </div>
    <div class="h-20 md:hidden" aria-hidden="true"></div>
@endif

@push('head')
<style>
    .gallery-slide { opacity: 0; transition: opacity .2s; z-index: 0; pointer-events: none; }
    @for($i = 1; $i <= $images->count(); $i++)
        .gallery-radio:nth-of-type({{ $i }}):checked ~ .product-gallery-main .gallery-slide:nth-of-type({{ $i }}) { opacity: 1; z-index: 1; pointer-events: auto; }
        .gallery-radio:nth-of-type({{ $i }}):checked ~ .gallery-thumbs .gallery-thumb:nth-of-type({{ $i }}) { border-color: var(--shop-primary); }
    @endfor
</style>
@endpush

@push('scripts')
@php
    $variantsJson = $product->variants->map(function ($v) {
        return [
            'id' => $v->id,
            'attribute_value_ids' => $v->attributeValues->pluck('id')->values()->all(),
            'in_stock' => $v->inStock(),
        ];
    })->values();
@endphp
<script>
    const variants = @json($variantsJson);
    const cartVariantInput = document.getElementById('cart-variant-id');
    const addForm = document.getElementById('product-add-to-cart-form');
    const addToCartBtn = document.getElementById('add-to-cart-btn');
    const variantHint = document.getElementById('variant-required-hint');
    const stickyAdd = document.querySelector('[data-sticky-add]');
    const buyNowTriggers = [...document.querySelectorAll('[data-buy-now-trigger]')];
    const hasVariants = variants.length > 0;
    const addToCartLabel = @json(__('Add to cart'));
    const outOfStockLabel = @json(__('Out of stock'));

    function setCartVariant(id) {
        if (cartVariantInput) cartVariantInput.value = id ? String(id) : '';
        variantHint?.classList.add('hidden');
    }

    function syncPurchaseControls(inStock, labelWhenDisabled = outOfStockLabel) {
        const available = Boolean(inStock);

        if (addToCartBtn) {
            addToCartBtn.disabled = !available;
            addToCartBtn.textContent = available ? addToCartLabel : labelWhenDisabled;
        }

        if (stickyAdd) {
            stickyAdd.disabled = !available;
            stickyAdd.textContent = available ? addToCartLabel : labelWhenDisabled;
        }

        buyNowTriggers.forEach((btn) => {
            btn.disabled = !available;
        });
    }

    document.querySelectorAll('.variant-option-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.variant-option-btn').forEach(b => {
                b.classList.remove('border-shop-primary', 'bg-shop-primary', 'text-white');
            });
            btn.classList.add('border-shop-primary', 'bg-shop-primary', 'text-white');
            setCartVariant(btn.dataset.variantId);
        });
    });

    const attrGroupCount = document.querySelectorAll('#variant-picker [data-attr-group]').length;
    const selectedByGroup = new Map();

    document.querySelectorAll('.variant-attr-btn').forEach(btn => {
        const groupKey = btn.dataset.attrGroup || btn.closest('[data-attr-group]')?.dataset.attrGroup || '';
        if (btn.getAttribute('aria-pressed') === 'true' || btn.classList.contains('bg-shop-primary')) {
            selectedByGroup.set(groupKey, Number.parseInt(btn.dataset.valueId, 10));
        }

        btn.addEventListener('click', () => {
            document.querySelectorAll(`.variant-attr-btn[data-attr-group="${groupKey}"]`).forEach(b => {
                b.classList.remove('border-shop-primary', 'bg-shop-primary', 'text-white');
                b.setAttribute('aria-pressed', 'false');
            });
            btn.classList.add('border-shop-primary', 'bg-shop-primary', 'text-white');
            btn.setAttribute('aria-pressed', 'true');
            selectedByGroup.set(groupKey, Number.parseInt(btn.dataset.valueId, 10));

            const selectedIds = Array.from(selectedByGroup.values());
            const match = selectedByGroup.size === attrGroupCount
                ? variants.find(v =>
                    v.attribute_value_ids.length === selectedIds.length &&
                    v.attribute_value_ids.every(id => selectedIds.includes(id))
                )
                : null;

            if (match) {
                setCartVariant(match.id);
                syncPurchaseControls(match.in_stock);
                if (window.htmx) {
                    htmx.ajax('GET', '{{ route('products.variant', $product->slug) }}?variant_id=' + match.id, {
                        target: '#variant-info',
                        swap: 'outerHTML',
                    });
                }
            } else {
                setCartVariant('');
                syncPurchaseControls(false);
            }
        });
    });

    addForm?.addEventListener('submit', (event) => {
        if (hasVariants && !cartVariantInput?.value) {
            event.preventDefault();
            variantHint?.classList.remove('hidden');
        }
    });

    const checkoutUrl = @json(route('checkout.show'));

    const submitAddForm = (buyNow = false) => {
        if (! addForm) {
            return;
        }

        if (buyNow) {
            addForm.setAttribute('data-buy-now', '1');
        }

        if (typeof addForm.requestSubmit === 'function') {
            addForm.requestSubmit();
        } else {
            addForm.submit();
        }
    };

    stickyAdd?.addEventListener('click', () => submitAddForm(false));

    buyNowTriggers.forEach((trigger) => {
        trigger.addEventListener('click', () => submitAddForm(true));
    });

    const detailQty = document.querySelector('[data-detail-qty]');
    const detailQtyInput = document.getElementById('detail-qty-input');

    detailQty?.querySelector('[data-qty-minus]')?.addEventListener('click', () => {
        if (detailQtyInput) {
            detailQtyInput.value = String(Math.max(1, (Number.parseInt(detailQtyInput.value, 10) || 1) - 1));
        }
    });

    detailQty?.querySelector('[data-qty-plus]')?.addEventListener('click', () => {
        if (detailQtyInput) {
            detailQtyInput.value = String(Math.min(99, (Number.parseInt(detailQtyInput.value, 10) || 1) + 1));
        }
    });

    document.body.addEventListener('htmx:afterSwap', (event) => {
        if (event.detail.target?.id !== 'variant-info') {
            return;
        }

        const inStock = event.detail.target.dataset.inStock !== '0';
        syncPurchaseControls(inStock);
    });

    document.body.addEventListener('htmx:afterRequest', (event) => {
        if (event.detail.elt !== addForm || ! event.detail.successful) {
            return;
        }

        if (addForm.getAttribute('data-buy-now') === '1') {
            addForm.removeAttribute('data-buy-now');
            window.location.assign(checkoutUrl);
        }
    });
</script>
@endpush
@endsection
