import { createApp, h, reactive } from 'vue';
import { router } from '@inertiajs/vue3';
import PageSkeleton from '@/Components/Skeleton/PageSkeleton.vue';

/**
 * Skeleton screens for page changes and the first load.
 *
 * When an Inertia page visit starts, a skeleton shaped like the destination
 * page covers the screen; once the new page is in place it fades away. It
 * stays up for a short minimum so the transition reads as a calm load rather
 * than a flicker. Form submissions, partial reloads and same-page visits
 * don't trigger it.
 */
const MIN_VISIBLE = 420; // ms
const FADE = 220; // ms, matches .page-skeleton transition

const state = reactive({ visible: false, leaving: false, variant: 'site' });
let shownAt = 0;
let hideTimer = null;

export function skeletonFor(pathname) {
    if (pathname.startsWith('/board') || pathname === '/dashboard') return 'board';
    if (/^\/(team|billing|profile|workspace)/.test(pathname)) return 'app';
    if (/^\/(login|register|forgot-password|reset-password|verify-email|confirm-password|invitations)/.test(pathname)) return 'auth';
    if (pathname.startsWith('/portal/')) return 'portal';
    return 'site';
}

function show(variant) {
    clearTimeout(hideTimer);
    state.variant = variant;
    state.leaving = false;
    state.visible = true;
    shownAt = performance.now();
}

function hide() {
    const wait = Math.max(0, MIN_VISIBLE - (performance.now() - shownAt));
    clearTimeout(hideTimer);
    hideTimer = setTimeout(() => {
        state.leaving = true;
        hideTimer = setTimeout(() => {
            state.visible = false;
            state.leaving = false;
        }, FADE);
    }, wait);
}

const Overlay = {
    setup() {
        return () =>
            state.visible
                ? h('div', { class: ['page-skeleton', state.leaving && 'is-leaving'], role: 'status', 'aria-label': 'Loading' }, [
                      h(PageSkeleton, { variant: state.variant }),
                  ])
                : null;
    },
};

/**
 * Mount the overlay and show it straight away for the first load.
 * Call `finishFirstLoad()` once the Inertia app has mounted.
 */
export function installPageSkeleton() {
    const el = document.createElement('div');
    document.body.appendChild(el);
    createApp(Overlay).mount(el);

    show(skeletonFor(window.location.pathname));

    router.on('start', (event) => {
        const visit = event.detail.visit;
        const target = new URL(visit.url, window.location.origin);
        const samePage = target.pathname === window.location.pathname;

        if (visit.method !== 'get' || visit.only?.length || visit.prefetch || samePage) return;

        show(skeletonFor(target.pathname));
    });

    router.on('finish', () => state.visible && hide());
}

export function finishFirstLoad() {
    // Wait for web fonts so the real page doesn't reflow right after appearing.
    (document.fonts?.ready ?? Promise.resolve()).then(hide);
}
