import { computed, ref } from 'vue';

/**
 * App-wide light / dark theme.
 *
 * The preference is 'light', 'dark' or 'system' (the default, following the
 * OS). It is stored in localStorage and applied before first paint by the
 * inline script in app.blade.php; this module keeps every toggle in sync.
 */
const preference = ref(typeof localStorage !== 'undefined' ? localStorage.getItem('theme') ?? 'system' : 'system');
const systemDark = ref(typeof window !== 'undefined' && window.matchMedia('(prefers-color-scheme: dark)').matches);

if (typeof window !== 'undefined') {
    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (event) => {
        systemDark.value = event.matches;
        if (preference.value === 'system') apply();
    });
}

const isDark = computed(() => preference.value === 'dark' || (preference.value === 'system' && systemDark.value));

function apply() {
    document.documentElement.classList.toggle('dark', isDark.value);
    document.querySelector('meta[name=theme-color]')?.setAttribute('content', isDark.value ? '#12100E' : '#FBF8F3');
}

/**
 * Switch theme. When the browser supports view transitions, the new theme
 * grows as a circle from the point that was clicked.
 *
 * @param {MouseEvent} [event]
 */
function toggle(event) {
    const next = isDark.value ? 'light' : 'dark';
    const commit = () => {
        preference.value = next;
        localStorage.setItem('theme', next);
        apply();
    };

    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (!document.startViewTransition || reduced || !event) {
        commit();
        return;
    }

    const x = event.clientX;
    const y = event.clientY;
    const radius = Math.hypot(Math.max(x, innerWidth - x), Math.max(y, innerHeight - y));

    document.startViewTransition(commit).ready.then(() => {
        document.documentElement.animate(
            { clipPath: [`circle(0px at ${x}px ${y}px)`, `circle(${radius}px at ${x}px ${y}px)`] },
            { duration: 550, easing: 'cubic-bezier(0.65, 0, 0.35, 1)', pseudoElement: '::view-transition-new(root)' },
        );
    });
}

export function useTheme() {
    return { isDark, preference, toggle };
}
