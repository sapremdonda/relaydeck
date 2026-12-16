import { onBeforeUnmount, onMounted, ref } from 'vue';

/**
 * Cycles `step` through 0…length-1 while `el` is on screen.
 * With prefers-reduced-motion the animation is skipped and the final step is
 * shown, so every demo still explains itself as a still image.
 */
export function useLoop(length, { interval = 2200, el = null, startAt = 0 } = {}) {
    const step = ref(startAt);
    let timer = null;
    let observer = null;

    const advance = () => (step.value = (step.value + 1) % length);
    const start = () => {
        if (!timer) timer = setInterval(advance, interval);
    };
    const stop = () => {
        clearInterval(timer);
        timer = null;
    };

    onMounted(() => {
        if (window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) {
            step.value = length - 1;
            return;
        }

        if (!el?.value || !('IntersectionObserver' in window)) {
            start();
            return;
        }

        observer = new IntersectionObserver(([entry]) => (entry.isIntersecting ? start() : stop()), { threshold: 0.25 });
        observer.observe(el.value);
    });

    onBeforeUnmount(() => {
        stop();
        observer?.disconnect();
    });

    return { step };
}
