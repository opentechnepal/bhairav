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
<footer class="mt-16 text-gray-300 border-t border-white/10" style="background: linear-gradient(180deg, #1b1618 0%, #100d0e 100%);">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <div>
                <p class="font-semibold text-white text-lg">{{ $shop->name }}</p>
                @if($shop->tagline)
                    <p class="mt-2 text-sm">{{ $shop->tagline }}</p>
                @endif
                @if($shop->footer_text)
                    <p class="mt-3 text-sm text-gray-400">{{ $shop->footer_text }}</p>
                @endif
                <div class="mt-4">
                    <x-shop.social-links :shop="$shop" />
                </div>
            </div>
            <div>
                <p class="font-semibold text-white mb-3">Shop</p>
                <ul class="space-y-2 text-sm">
                    <li><a href="{{ route('products.index') }}" class="hover:text-white">All products</a></li>
                    @if($shop->checkoutEnabled())
                        <li><a href="{{ route('cart.index') }}" class="hover:text-white">Your cart</a></li>
                        @auth
                            <li><a href="{{ route('account.orders.index') }}" class="hover:text-white">Order history</a></li>
                            <li><a href="{{ route('account.profile.edit') }}" class="hover:text-white">My account</a></li>
                        @endauth
                    @elseif(auth()->check())
                        <li><a href="{{ route('account.profile.edit') }}" class="hover:text-white">My account</a></li>
                    @endif
                    @foreach($footerPages as $page)
                        <li><a href="{{ route('pages.show', $page->slug) }}" class="hover:text-white">{{ $page->title }}</a></li>
                    @endforeach
                </ul>
            </div>
            <div>
                <p class="font-semibold text-white mb-3">Support</p>
                <ul class="space-y-2 text-sm">
                    @if($shop->support_email)
                        <li><a href="mailto:{{ $shop->support_email }}" class="hover:text-white">{{ $shop->support_email }}</a></li>
                    @endif
                    @if($shop->support_phone)
                        <li><span>Phone: {{ $shop->support_phone }}</span></li>
                    @endif
                    @if($shop->isCatalogOnly() && $shop->whatsappInquiryUrl())
                        <li><a href="{{ $shop->whatsappInquiryUrl() }}" target="_blank" rel="noopener noreferrer" class="hover:text-white">WhatsApp</a></li>
                    @endif
                    {{-- TODO(client): confirm the real Banepa address, phone number, opening hours and social links. --}}
                    <li class="text-gray-500">Sun–Fri, 10:00–18:00 NPT</li>
                </ul>
            </div>
        </div>
        <div class="mt-10 pt-6 border-t border-gray-800 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-gray-500">
            <p>&copy; {{ date('Y') }} {{ $shop->name }}. @if($shop->showsPrices())All prices in NPR.@endif</p>
            <div class="flex flex-col sm:items-end gap-1">
                @if($shop->checkoutEnabled())
                    <p>Payments via eSewa & Khalti</p>
                @endif
                <p>
                    Developed by
                    <a href="https://kushal28.com.np" target="_blank" rel="noopener noreferrer" class="text-gray-400 hover:text-white transition-colors underline underline-offset-2">Kushal Shrestha</a>
                </p>
            </div>
        </div>
    </div>
</footer>
