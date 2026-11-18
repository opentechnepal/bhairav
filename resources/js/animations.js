/**
 * Bhairav storefront motion.
 *
 * Rules: transform/opacity only, one shared rAF loop, passive scroll listeners,
 * reduced motion disables rather than slows, no scroll-jacking.
 */

const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
const finePointer = window.matchMedia('(pointer: fine)');

export const motionOK = () => ! reduceMotion.matches;
export const finePointerOK = () => finePointer.matches;

const frameCallbacks = new Set();
let frameTicking = false;
let frameStarted = false;

const runFrame = () => {
    frameTicking = false;
    frameCallbacks.forEach((callback) => callback());
};

const scheduleFrame = () => {
    if (frameTicking) {
        return;
    }

    frameTicking = true;
    window.requestAnimationFrame(runFrame);
};

/**
 * One shared requestAnimationFrame loop for scroll-driven effects.
 * Returns an unsubscribe function.
 */
export const onFrame = (callback) => {
    frameCallbacks.add(callback);

    if (! frameStarted) {
        frameStarted = true;
        window.addEventListener('scroll', scheduleFrame, { passive: true });
        window.addEventListener('resize', scheduleFrame, { passive: true });
        scheduleFrame();
    }

    return () => frameCallbacks.delete(callback);
};

let revealObserver = null;

const reveal = (element) => {
    element.classList.add('is-visible');
    revealObserver?.unobserve(element);
};

/**
 * Section/card reveals. Safe to call again after HTMX swaps.
 */
export const initReveals = (root = document) => {
    const elements = root.querySelectorAll('[data-reveal]:not([data-reveal-bound])');

    if (! elements.length) {
        return;
    }

    if (! motionOK()) {
        elements.forEach((element) => {
            element.dataset.revealBound = '1';
            element.classList.add('scroll-reveal', 'is-visible');
        });

        return;
    }

    if (! revealObserver) {
        revealObserver = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    reveal(entry.target);
                }
            });
        }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
    }

    elements.forEach((element) => {
        element.dataset.revealBound = '1';
        element.classList.add('scroll-reveal');
        element.style.setProperty('--reveal-index', element.dataset.revealStagger ?? '0');
        revealObserver.observe(element);
    });
};

export const initRevealListeners = () => {
    initReveals();

    document.body.addEventListener('htmx:afterSwap', (event) => {
        if (event.detail.target instanceof HTMLElement) {
            initReveals(event.detail.target);
        }
    });

    document.body.addEventListener('htmx:load', (event) => {
        if (event.detail.elt instanceof HTMLElement) {
            initReveals(event.detail.elt);
        }
    });
};

export const initScrollProgress = () => {
    const bar = document.getElementById('scroll-progress');
    const button = document.getElementById('back-to-top');

    if (! bar && ! button) {
        return;
    }

    onFrame(() => {
        const max = document.documentElement.scrollHeight - window.innerHeight;
        const progress = max > 0 ? Math.min(1, Math.max(0, window.scrollY / max)) : 0;

        if (bar) {
            bar.style.transform = `scaleX(${progress})`;
        }

        if (button) {
            button.classList.toggle('is-visible', window.scrollY > 600);
        }
    });

    button?.addEventListener('click', () => {
        window.scrollTo({ top: 0, behavior: motionOK() ? 'smooth' : 'auto' });
    });
};

export const initHeroChoreography = () => {
    document.documentElement.classList.add('hero-ready');

    const parallax = [...document.querySelectorAll('[data-parallax-crest]')];

    if (! parallax.length || ! motionOK()) {
        return;
    }

    onFrame(() => {
        const offset = Math.min(60, window.scrollY * 0.04);

        parallax.forEach((element) => {
            element.style.transform = `translate3d(0, calc(-50% - ${offset}px), 0)`;
        });
    });
};

const MASCOT_IDLE_MS = 250;
const MASCOT_SLEEP_MS = 4000;

export const initMascot = () => {
    const mascot = document.getElementById('scroll-mascot');

    if (! mascot) {
        return;
    }

    if (navigator.connection?.saveData) {
        mascot.hidden = true;

        return;
    }

    // On small product pages, the sticky buy bar owns the bottom edge.
    if (document.querySelector('[data-product-sticky-cart]') && window.innerWidth < 768) {
        mascot.hidden = true;

        return;
    }

    const sit = () => {
        mascot.classList.remove('is-running', 'is-sleeping', 'is-step-b');
        mascot.classList.add('is-sitting');
    };

    const button = mascot.querySelector('.scroll-mascot-button');
    let hopping = false;
    let hopTimer = 0;
    let speechTimer = 0;

    button?.addEventListener('click', () => {
        if (hopping) {
            return;
        }

        hopping = true;
        window.clearTimeout(hopTimer);
        window.clearTimeout(speechTimer);

        if (motionOK()) {
            mascot.classList.add('is-hopping');
        }

        mascot.classList.add('is-speaking');

        hopTimer = window.setTimeout(() => {
            mascot.classList.remove('is-hopping');
            hopping = false;
        }, 350);

        speechTimer = window.setTimeout(() => {
            mascot.classList.remove('is-speaking');
        }, 1200);
    });

    if (! motionOK()) {
        sit();

        return;
    }

    let lastY = window.scrollY;
    let idleTimer = 0;
    let sleepTimer = 0;
    let stepTimer = 0;

    const stopStepping = () => {
        window.clearInterval(stepTimer);
        stepTimer = 0;
        mascot.classList.remove('is-step-b');
    };

    const startStepping = () => {
        if (stepTimer) {
            return;
        }

        stepTimer = window.setInterval(() => {
            mascot.classList.toggle('is-step-b');
        }, 140);
    };

    const goIdle = () => {
        mascot.classList.remove('is-running', 'is-step-b');
        stopStepping();
        mascot.classList.add('is-sitting');
    };

    const goSleep = () => {
        mascot.classList.remove('is-running', 'is-sitting', 'is-step-b');
        stopStepping();
        mascot.classList.add('is-sleeping');
    };

    onFrame(() => {
        const y = window.scrollY;
        const max = document.documentElement.scrollHeight - window.innerHeight;
        const progress = max > 0 ? Math.min(1, Math.max(0, y / max)) : 0;
        const width = mascot.offsetWidth;
        const x = 16 + progress * Math.max(0, window.innerWidth - width - 32);

        mascot.style.transform = `translate3d(${x}px, 0, 0)`;

        const delta = y - lastY;

        if (delta < 0) {
            mascot.classList.add('is-backwards');
        } else if (delta > 0) {
            mascot.classList.remove('is-backwards');
        }

        if (delta !== 0) {
            mascot.classList.remove('is-sitting', 'is-sleeping');
            mascot.classList.add('is-running');
            startStepping();
        }

        lastY = y;

        window.clearTimeout(idleTimer);
        window.clearTimeout(sleepTimer);

        idleTimer = window.setTimeout(goIdle, MASCOT_IDLE_MS);
        sleepTimer = window.setTimeout(goSleep, MASCOT_SLEEP_MS);
    });
};

export const initAnimations = () => {
    if (motionOK()) {
        document.documentElement.classList.add('motion-ready');
    }

    initRevealListeners();
    initScrollProgress();
    initHeroChoreography();
    initMascot();
};
