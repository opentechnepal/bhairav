@php
    $footerPages = collect();

    if (\Illuminate\Support\Facades\Schema::hasTable('shop_pages')) {
        $footerPages = \App\Models\ShopPage::query()
            ->where('shop_id', $shop->id)
            ->where('is_published', true)
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get(['slug', 'title']);
    }
@endphp
<footer class="store-footer mt-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="grid grid-cols-1 gap-10 md:grid-cols-3 md:gap-8">
            <div class="md:pr-8">
                <p class="store-footer-title text-lg font-semibold">{{ $shop->name }}</p>
                @if($shop->tagline)
                    <p class="mt-2 text-sm">{{ $shop->tagline }}</p>
                @endif
                @if($shop->footer_text)
                    <p class="mt-3 text-sm">{{ $shop->footer_text }}</p>
                @endif
                <div class="mt-4">
                    <x-shop.social-links :shop="$shop" />
                </div>
            </div>
            <div>
                <p class="store-footer-title font-semibold mb-3">Shop</p>
                <ul class="space-y-2 text-sm">
                    <li><a href="{{ route('products.index') }}">All products</a></li>
                    @if($shop->checkoutEnabled())
                        <li><a href="{{ route('cart.index') }}">Your cart</a></li>
                        @auth
                            <li><a href="{{ route('account.orders.index') }}">Order history</a></li>
                            <li><a href="{{ route('account.profile.edit') }}">My account</a></li>
                        @endauth
                    @elseif(auth()->check())
                        <li><a href="{{ route('account.profile.edit') }}">My account</a></li>
                    @endif
                    @foreach($footerPages as $page)
                        <li><a href="{{ route('pages.show', $page->slug) }}">{{ $page->title }}</a></li>
                    @endforeach
                </ul>
            </div>
            <div>
                <p class="store-footer-title font-semibold mb-3">Support</p>
                <ul class="space-y-2 text-sm">
                    <li><span>Banepa, Kavre · Kathmandu Valley &amp; Nepal-wide delivery</span></li>
                    @if($shop->support_email)
                        <li><a href="mailto:{{ $shop->support_email }}">{{ $shop->support_email }}</a></li>
                    @endif
                    @if($shop->support_phone)
                        <li><span>Phone: {{ $shop->support_phone }}</span></li>
                    @endif
                    @if($shop->isCatalogOnly() && $shop->whatsappInquiryUrl())
                        <li><a href="{{ $shop->whatsappInquiryUrl() }}" target="_blank" rel="noopener noreferrer">WhatsApp</a></li>
                    @endif
                    <li><span>Sun–Fri, 10:00–18:00 NPT</span></li>
                </ul>
            </div>
        </div>
        <div class="store-footer-bottom mt-10 pt-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 text-xs">
            <p>&copy; {{ date('Y') }} {{ $shop->name }}. @if($shop->showsPrices())All prices in NPR.@endif</p>
            <div class="flex flex-col sm:items-end gap-2">
                @if($shop->checkoutEnabled())
                    <div class="flex flex-wrap items-center gap-1.5" aria-label="Accepted payment methods">
                        @foreach(['eSewa', 'Khalti', 'Cash on Delivery', 'Bank Transfer'] as $method)
                            <span class="inline-flex items-center rounded-full border border-[var(--shop-border)] bg-[var(--shop-surface)] px-2.5 py-0.5 text-[11px] font-semibold store-text-secondary">
                                {{ $method }}
                            </span>
                        @endforeach
                    </div>
                @endif
                <p>
                    Developed by
                    <a href="https://kushal28.com.np" target="_blank" rel="noopener noreferrer" class="underline underline-offset-2">Kushal Shrestha</a>
                </p>
            </div>
        </div>
    </div>
</footer>
