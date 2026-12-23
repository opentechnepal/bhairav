@if(isset($popupAd))
<div
    class="popup-ad-root pointer-events-auto fixed inset-0 z-[110] flex items-center justify-center p-4 sm:p-6 overflow-y-auto"
    data-popup-ad-id="{{ $popupAd->id }}"
    data-popup-visible="1"
    data-popup-cookie="{{ \App\Models\ShopPopupAd::seenCookieName($popupAd->shop_id, $popupAd->id) }}"
    data-popup-max-age="{{ \App\Models\ShopPopupAd::seenCookieMaxAgeSeconds() }}"
    role="dialog"
    aria-modal="true"
    aria-label="{{ $popupAd->title }}"
>
    <div
        class="popup-ad-backdrop fixed inset-0"
        data-popup-dismiss
        aria-hidden="true"
    ></div>

    <div
        class="popup-ad-panel relative z-10 my-auto w-full max-w-lg"
    >
        <div class="popup-ad-frame">
            <button
                type="button"
                class="popup-ad-close"
                aria-label="Close promotion"
                data-popup-dismiss
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>

            <div class="popup-ad-header">
                <span class="popup-ad-badge">
                    <svg class="h-3 w-3 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M12 13.5c-2.6 0-5.2 2.1-5.8 4.6-.4 1.6.8 2.9 2.4 2.9 1.1 0 2.1-.5 3.4-.5s2.3.5 3.4.5c1.6 0 2.8-1.3 2.4-2.9-.6-2.5-3.2-4.6-5.8-4.6zM6.5 11.5c1.2 0 2.1-1.3 2.1-2.8S7.7 5.9 6.5 5.9 4.4 7.2 4.4 8.7s.9 2.8 2.1 2.8zm3.7-2.7c1.2 0 2.1-1.4 2.1-3s-.9-3-2.1-3-2.1 1.4-2.1 3 .9 3 2.1 3zm3.6 0c1.2 0 2.1-1.4 2.1-3s-.9-3-2.1-3-2.1 1.4-2.1 3 .9 3 2.1 3zm3.7 2.7c1.2 0 2.1-1.3 2.1-2.8s-.9-2.8-2.1-2.8-2.1 1.3-2.1 2.8.9 2.8 2.1 2.8z"/>
                    </svg>
                    <span>Special offer</span>
                </span>
                <h2 class="popup-ad-title">{{ $popupAd->title }}</h2>
                <p class="popup-ad-sub">Exclusive offer from {{ $shop?->name ?? config('app.name', 'Bhairav Pet Products') }}</p>
            </div>

            <a href="{{ $popupAd->ctaHref() }}" class="popup-ad-image-link block" data-popup-dismiss>
                <div class="popup-ad-image-wrap">
                    <img
                        src="{{ $popupAd->imageUrl() }}"
                        alt="{{ $popupAd->title }}"
                        class="popup-ad-image"
                        loading="eager"
                        decoding="async"
                    >
                    <div class="popup-ad-image-shine" aria-hidden="true"></div>
                </div>
            </a>

            <div class="popup-ad-footer">
                <a
                    href="{{ $popupAd->ctaHref() }}"
                    class="popup-ad-cta btn-primary"
                    data-popup-dismiss
                >
                    <span>{{ $popupAd->cta_label }}</span>
                    <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                    </svg>
                </a>
                <button type="button" class="popup-ad-dismiss" data-popup-dismiss>
                    Maybe later
                </button>
            </div>
        </div>
    </div>
</div>
@endif
