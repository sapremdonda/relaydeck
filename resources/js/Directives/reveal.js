/**
 * v-reveal: fade/slide an element in the first time it scrolls into view.
 *
 *   <div v-reveal>…</div>
 *   <div v-reveal="{ delay: 120, variant: 'left' }">…</div>
 *
 * Variants: 'up' (default), 'left', 'scale'. Elements already on screen when
 * the page loads animate in immediately. Honours prefers-reduced-motion via CSS.
 */
let observer = null;

function getObserver() {
    if (observer || typeof window === 'undefined' || !('IntersectionObserver' in window)) return observer;

    observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        },
        { rootMargin: '0px 0px -8% 0px', threshold: 0.12 },
    );

    return observer;
}

export const reveal = {
    mounted(el, binding) {
        const options = typeof binding.value === 'number' ? { delay: binding.value } : binding.value ?? {};

        el.classList.add('reveal');
        if (options.variant === 'left') el.classList.add('reveal-left');
        if (options.variant === 'scale') el.classList.add('reveal-scale');
        if (options.delay) el.style.setProperty('--reveal-delay', `${options.delay}ms`);

        const io = getObserver();
        if (io) io.observe(el);
        else el.classList.add('is-visible');
    },
    unmounted(el) {
        observer?.unobserve(el);
    },
};
