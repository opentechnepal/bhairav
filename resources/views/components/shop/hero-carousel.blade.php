@props([
    'slides',
    'shop',
])

@php
    $hasCarousel = $slides->isNotEmpty();
    $hasBrandingFallback = ! $hasCarousel && $shop->heroImageUrl();
@endphp

@if($hasCarousel)
<section
    class="hero-carousel-card overflow-hidden mb-12 relative"
    data-hero-carousel
    data-hero-autoplay="{{ $slides->count() > 1 ? '6000' : '0' }}"
    role="region"
    aria-roledescription="carousel"
    aria-label="Homepage highlights"
>
    <div class="relative hero-carousel-track" aria-live="polite" data-hero-track>
        @foreach($slides as $i => $slide)
            <div
                data-hero-slide="{{ $i }}"
                @class([
                    'hero-slide--active' => $i === 0,
                    'hero-slide--idle' => $i > 0,
                ])
            >
                <div class="hero-slide__content">
                    @include('components.shop.hero-slide-panel', [
                        'eyebrow' => $slide->eyebrow,
                        'headline' => $slide->headline,
                        'subtitle' => $slide->subtitle,
                        'imageUrl' => $slide->imageUrl(),
                        'deferImage' => $i > 0,
                        'ctaLabel' => $slide->cta_label,
                        'ctaHref' => $slide->ctaHref(),
                        'secondaryCtaLabel' => $slide->secondary_cta_label,
                        'secondaryCtaHref' => $slide->secondaryCtaHref(),
                        'shop' => $shop,
                        'index' => $i,
                        'total' => $slides->count(),
                    ])
                </div>
            </div>
        @endforeach
    </div>

    @if($slides->count() > 1)
        <div class="hero-controls pointer-events-none absolute inset-x-0 bottom-0 z-20 flex items-center justify-center gap-3 px-6 pb-4 pt-2 sm:px-8 lg:px-12 lg:pb-5">
            <button
                type="button"
                class="hero-carousel-btn shrink-0"
                aria-label="Previous slide"
                data-hero-prev
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
                </svg>
            </button>

            <div class="flex flex-wrap items-center justify-center gap-1" role="tablist" aria-label="Choose slide">
                @foreach($slides as $i => $slide)
                    <button
                        type="button"
                        role="tab"
                        class="hero-dot {{ $i === 0 ? 'is-active' : '' }}"
                        aria-label="Slide {{ $i + 1 }}{{ filled($slide->headline) ? ': '.$slide->headline : '' }}"
                        aria-selected="{{ $i === 0 ? 'true' : 'false' }}"
                        data-hero-dot="{{ $i }}"
                    >
                        <span class="hero-dot-track">
                            <span class="hero-dot-fill" data-hero-dot-fill></span>
                        </span>
                    </button>
                @endforeach
            </div>

            <button
                type="button"
                class="hero-carousel-btn shrink-0"
                aria-label="Next slide"
                data-hero-next
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                </svg>
            </button>
        </div>
    @endif
</section>
@elseif($hasBrandingFallback)
<section class="hero-carousel-card overflow-hidden mb-12 relative" data-hero-carousel data-hero-fallback="branding">
    @include('components.shop.hero-slide-panel', [
        'eyebrow' => 'Banepa · Kavre · Nepal',
        'headline' => $shop->name,
        'subtitle' => $shop->tagline,
        'imageUrl' => $shop->heroImageUrl(),
        'ctaLabel' => 'Shop pet supplies',
        'ctaHref' => route('products.index'),
        'secondaryCtaLabel' => 'Browse by pet',
        'secondaryCtaHref' => '#categories',
        'shop' => $shop,
    ])
</section>
@else
<section class="hero-carousel-card overflow-hidden mb-12 relative" data-hero-carousel data-hero-fallback="static">
    @include('components.shop.hero-slide-panel', [
        'eyebrow' => 'Banepa · Kavre · Nepal',
        'headline' => $shop->name,
        'subtitle' => $shop->tagline,
        'imageUrl' => null,
        'ctaLabel' => 'Shop pet supplies',
        'ctaHref' => route('products.index'),
        'secondaryCtaLabel' => 'Browse by pet',
        'secondaryCtaHref' => '#categories',
        'shop' => $shop,
    ])
</section>
@endif

@once
    @push('scripts')
    <script>
        // hero autoplay + laptop sleep = timer stack = frozen page. pause on tab hidden — kushal 2am fix
        document.querySelectorAll('[data-hero-carousel][data-hero-autoplay]').forEach((carousel) => {
            const slides = [...carousel.querySelectorAll('[data-hero-slide]')];
            if (slides.length < 2) {
                return;
            }

            const TRANSITION_MS = 550;
            const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            let index = 0;
            let slideTimer = null;
            let transitionTimer = null;
            let animating = false;
            let isHovered = false;
            let isInViewport = true;
            const autoplayMs = Number(carousel.dataset.heroAutoplay || 0);
            const dots = [...carousel.querySelectorAll('[data-hero-dot]')];
            const prev = carousel.querySelector('[data-hero-prev]');
            const next = carousel.querySelector('[data-hero-next]');
            const dotFills = [...carousel.querySelectorAll('[data-hero-dot-fill]')];

            const slideClasses = [
                'hero-slide--active',
                'hero-slide--idle',
                'hero-slide--underneath',
                'hero-slide--entering',
                'hero-slide--visible',
                'hero-slide--from-end',
                'hero-slide--from-start',
            ];

            const loadSlideImage = (slide) => {
                const img = slide?.querySelector('img[data-src]');

                if (! img) {
                    return;
                }

                img.src = img.dataset.src;
                img.removeAttribute('data-src');
            };

            const canAutoplay = () => (
                ! prefersReducedMotion
                && autoplayMs > 0
                && ! isHovered
                && isInViewport
                && ! document.hidden
                && ! document.body.classList.contains('storefront-idle')
                && ! document.body.classList.contains('storefront-scrolling')
            );

            const updateDots = () => {
                dots.forEach((dot, i) => {
                    const active = i === index;

                    dot.classList.toggle('is-active', active);
                    dot.setAttribute('aria-selected', active ? 'true' : 'false');
                });
            };

            const fillOf = () => dotFills[index] ?? null;

            const getProgressScale = () => {
                const fill = fillOf();

                if (! fill) {
                    return 0;
                }

                const transform = window.getComputedStyle(fill).transform;

                if (! transform || transform === 'none') {
                    return 0;
                }

                return new DOMMatrix(transform).a;
            };

            const setProgressScale = (scale, { animate = false, durationMs = 0 } = {}) => {
                const fill = fillOf();

                if (! fill) {
                    return;
                }

                fill.style.transition = animate ? `transform ${durationMs}ms linear` : 'none';
                fill.style.transform = `scaleX(${scale})`;
            };

            const resetProgress = () => {
                dotFills.forEach((fill, i) => {
                    fill.style.transition = 'none';
                    fill.style.transform = `scaleX(${i === index ? 0 : 0})`;
                });
            };

            const runProgress = (fromScale, durationMs) => {
                if (autoplayMs <= 0 || prefersReducedMotion) {
                    return;
                }

                setProgressScale(fromScale, { animate: false });
                void fillOf()?.offsetWidth;
                setProgressScale(1, { animate: true, durationMs });
            };

            const pauseProgress = () => {
                setProgressScale(getProgressScale(), { animate: false });
            };

            const getRemainingMs = () => {
                const scale = getProgressScale();

                return Math.max(0, Math.round(autoplayMs * (1 - scale)));
            };

            const clearSlideTimer = () => {
                if (slideTimer !== null) {
                    window.clearTimeout(slideTimer);
                    slideTimer = null;
                }

                if (transitionTimer !== null) {
                    window.clearTimeout(transitionTimer);
                    transitionTimer = null;
                }
            };

            const scheduleNextSlide = (delayMs) => {
                clearSlideTimer();

                if (! canAutoplay()) {
                    return;
                }

                slideTimer = window.setTimeout(() => show(index + 1, 1), delayMs);
            };

            const beginAutoplayCycle = () => {
                if (animating || ! canAutoplay()) {
                    return;
                }

                runProgress(0, autoplayMs);
                scheduleNextSlide(autoplayMs);
            };

            const pauseAutoplay = () => {
                clearSlideTimer();
                pauseProgress();
            };

            const resumeAutoplay = () => {
                if (animating || ! canAutoplay()) {
                    return;
                }

                const remainingMs = getRemainingMs();

                if (remainingMs <= 0) {
                    show(index + 1, 1);

                    return;
                }

                runProgress(getProgressScale(), remainingMs);
                scheduleNextSlide(remainingMs);
            };

            const finishTransition = (outgoing, incoming) => {
                if (! animating) {
                    return;
                }

                animating = false;

                outgoing.classList.remove('hero-slide--active', 'hero-slide--underneath');
                outgoing.classList.add('hero-slide--idle');

                incoming.classList.remove(
                    'hero-slide--entering',
                    'hero-slide--visible',
                    'hero-slide--from-end',
                    'hero-slide--from-start',
                );
                incoming.classList.add('hero-slide--active');

                if (! isHovered) {
                    beginAutoplayCycle();
                } else {
                    resetProgress();
                }
            };

            const showInstant = (nextIndex) => {
                index = (nextIndex + slides.length) % slides.length;

                loadSlideImage(slides[index]);

                slides.forEach((slide, i) => {
                    slide.classList.remove(...slideClasses);
                    slide.classList.add(i === index ? 'hero-slide--active' : 'hero-slide--idle');
                });

                updateDots();
                clearSlideTimer();

                if (! isHovered) {
                    beginAutoplayCycle();
                } else {
                    resetProgress();
                }
            };

            const showAnimated = (nextIndex, direction) => {
                const targetIndex = (nextIndex + slides.length) % slides.length;
                if (targetIndex === index || animating) {
                    return;
                }

                animating = true;
                clearSlideTimer();
                resetProgress();

                const outgoing = slides[index];
                const incoming = slides[targetIndex];

                loadSlideImage(incoming);

                incoming.classList.remove('hero-slide--idle');
                incoming.classList.add(
                    'hero-slide--entering',
                    direction > 0 ? 'hero-slide--from-end' : 'hero-slide--from-start',
                );

                outgoing.classList.remove('hero-slide--active');
                outgoing.classList.add('hero-slide--underneath');

                void incoming.offsetWidth;

                requestAnimationFrame(() => {
                    incoming.classList.add('hero-slide--visible');
                });

                index = targetIndex;
                updateDots();

                transitionTimer = window.setTimeout(() => finishTransition(outgoing, incoming), TRANSITION_MS);

                // animating stuck true after tab nap = carousel eats the main thread. muge.
                window.setTimeout(() => finishTransition(outgoing, incoming), TRANSITION_MS + 1200);
            };

            const show = (nextIndex, direction = 1) => {
                if (prefersReducedMotion) {
                    showInstant(nextIndex);
                    return;
                }

                showAnimated(nextIndex, direction);
            };

            prev?.addEventListener('click', () => {
                show(index - 1, -1);
            });

            next?.addEventListener('click', () => {
                show(index + 1, 1);
            });

            dots.forEach((dot) => {
                dot.addEventListener('click', () => {
                    const target = Number(dot.dataset.heroDot);
                    show(target, target > index ? 1 : -1);
                });
            });

            carousel.addEventListener('keydown', (event) => {
                if (event.key === 'ArrowLeft') {
                    event.preventDefault();
                    show(index - 1, -1);
                } else if (event.key === 'ArrowRight') {
                    event.preventDefault();
                    show(index + 1, 1);
                }
            });

            let swipeStartX = null;

            const track = carousel.querySelector('[data-hero-track]');

            track?.addEventListener('pointerdown', (event) => {
                if (event.pointerType !== 'touch') {
                    return;
                }

                swipeStartX = event.clientX;
                pauseAutoplay();
            });

            const endSwipe = (event) => {
                if (swipeStartX === null) {
                    return;
                }

                const dx = event.clientX - swipeStartX;

                swipeStartX = null;

                if (Math.abs(dx) > 48) {
                    show(index + (dx < 0 ? 1 : -1), dx < 0 ? 1 : -1);

                    return;
                }

                if (! animating) {
                    resumeAutoplay();
                }
            };

            track?.addEventListener('pointerup', endSwipe);
            track?.addEventListener('pointercancel', (event) => {
                swipeStartX = null;
                pauseProgress();
            });

            carousel.addEventListener('mouseenter', () => {
                isHovered = true;
                pauseAutoplay();
            });

            carousel.addEventListener('mouseleave', () => {
                isHovered = false;

                if (! animating) {
                    resumeAutoplay();
                }
            });

            document.addEventListener('visibilitychange', () => {
                if (document.hidden) {
                    pauseAutoplay();
                    clearSlideTimer();

                    return;
                }

                if (animating) {
                    animating = false;
                    clearSlideTimer();
                    showInstant(index);
                }

                if (! isHovered && ! document.body.classList.contains('storefront-idle') && isInViewport) {
                    resumeAutoplay();
                }
            });

            window.addEventListener('storefront:idle', () => pauseAutoplay());
            window.addEventListener('storefront:scrolling', () => pauseAutoplay());
            window.addEventListener('storefront:active', () => {
                if (canAutoplay() && ! animating) {
                    resumeAutoplay();
                }
            });
            window.addEventListener('storefront:scroll-end', () => {
                if (canAutoplay() && ! animating) {
                    resumeAutoplay();
                }
            });

            const viewportObserver = new IntersectionObserver(([entry]) => {
                isInViewport = entry.isIntersecting;

                if (! isInViewport) {
                    pauseAutoplay();

                    return;
                }

                loadSlideImage(slides[index]);

                if (canAutoplay() && ! animating) {
                    resumeAutoplay();
                }
            }, { threshold: 0.15 });

            viewportObserver.observe(carousel);

            updateDots();
            beginAutoplayCycle();
        });
    </script>
    @endpush
@endonce
