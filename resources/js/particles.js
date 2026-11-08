const prefersReducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const readCssColor = (name, fallback) => {
    const value = getComputedStyle(document.documentElement).getPropertyValue(name).trim();

    return value || fallback;
};

export const initHeroParticles = () => {
    const canvas = document.getElementById('hero-canvas');

    if (! canvas || prefersReducedMotion()) {
        return;
    }

    const ctx = canvas.getContext('2d');

    if (! ctx) {
        return;
    }

    // nested O(n²) link loop was melting laptops. dots only now — still looks fine — kushal
    const primaryColor = readCssColor('--shop-primary', '#7c3aed');
    const accentColor = readCssColor('--shop-accent', '#22d3ee');
    const particleCount = window.innerWidth < 768 ? 28 : 40;
    const idlePauseMs = 10000;
    let running = false;
    let width = 0;
    let height = 0;
    let animationId = 0;
    let idleTimer = 0;
    let particles = [];

    const stopLoop = () => {
        running = false;
        window.cancelAnimationFrame(animationId);
    };

    const startLoop = () => {
        if (running || document.hidden || document.body.classList.contains('storefront-idle')
            || document.body.classList.contains('storefront-scrolling')) {
            return;
        }

        running = true;
        draw();
    };

    const bumpActivity = () => {
        window.clearTimeout(idleTimer);
        startLoop();
        idleTimer = window.setTimeout(stopLoop, idlePauseMs);
    };

    const resize = () => {
        width = window.innerWidth;
        height = window.innerHeight;
        canvas.width = width;
        canvas.height = height;
    };

    const createParticles = () => {
        particles = Array.from({ length: particleCount }, (_, index) => ({
            x: Math.random() * width,
            y: Math.random() * height,
            vx: (Math.random() - 0.5) * 0.3,
            vy: (Math.random() - 0.5) * 0.3,
            radius: Math.random() * 1.4 + 0.5,
            color: index % 2 === 0 ? primaryColor : accentColor,
        }));
    };

    const draw = () => {
        if (! running || document.hidden || document.body.classList.contains('storefront-idle')
            || document.body.classList.contains('storefront-scrolling')) {
            return;
        }

        ctx.clearRect(0, 0, width, height);

        for (const particle of particles) {
            particle.x += particle.vx;
            particle.y += particle.vy;

            if (particle.x < 0 || particle.x > width) {
                particle.vx *= -1;
            }

            if (particle.y < 0 || particle.y > height) {
                particle.vy *= -1;
            }

            ctx.beginPath();
            ctx.arc(particle.x, particle.y, particle.radius, 0, Math.PI * 2);
            ctx.fillStyle = particle.color;
            ctx.fill();
        }

        animationId = window.requestAnimationFrame(draw);
    };

    resize();
    createParticles();
    bumpActivity();

    window.addEventListener('resize', () => {
        resize();
        createParticles();
    });

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            stopLoop();
            window.clearTimeout(idleTimer);
        } else {
            bumpActivity();
        }
    });

    ['mousemove', 'touchstart', 'keydown', 'click'].forEach((eventName) => {
        window.addEventListener(eventName, bumpActivity, { passive: true });
    });

    window.addEventListener('storefront:scrolling', stopLoop);
    window.addEventListener('storefront:scroll-end', bumpActivity);
};
