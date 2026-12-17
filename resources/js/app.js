import '../css/app.css';
import './bootstrap';

import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createPinia } from 'pinia';
import { createApp, h } from 'vue';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';
import { reveal } from './Directives/reveal';
import Icon from './Components/Icon.vue';
import { finishFirstLoad, installPageSkeleton } from './Support/pageSkeleton';
import { installScrollbar } from './Support/scrollbar';
import { installTooltips } from './Support/tooltips';

const appName = 'RelayDeck';

installPageSkeleton();
installTooltips();
installScrollbar();

// Liquid glass: a very faint sheen follows the pointer, but only over small
// glass elements (buttons, cards). Large panels, bars and columns stay still.
const SHEEN_MAX = 420; // px; anything wider or taller never tracks the pointer

let sheenEvent = null;

document.addEventListener(
    'pointermove',
    (event) => {
        if (event.pointerType !== 'mouse') return;
        // At most one update per frame, however fast the mouse moves.
        if (sheenEvent === null) requestAnimationFrame(updateSheen);
        sheenEvent = event;
    },
    { passive: true },
);

function updateSheen() {
    const event = sheenEvent;
    sheenEvent = null;
    const el = event.target.closest?.('.btn-outline, .card-surface, .glass');
    if (!el) return;
    const rect = el.getBoundingClientRect();
    if (rect.width > SHEEN_MAX || rect.height > SHEEN_MAX) return;
    el.style.setProperty('--mx', `${event.clientX - rect.left}px`);
    el.style.setProperty('--my', `${event.clientY - rect.top}px`);
}

createInertiaApp({
    // Every tab reads simply "RelayDeck", whichever page is open.
    title: () => appName,
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob('./Pages/**/*.vue'),
        ),
    setup({ el, App, props, plugin }) {
        const app = createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(createPinia())
            .use(ZiggyVue)
            .directive('reveal', reveal)
            .component('Icon', Icon)
            .mount(el);

        finishFirstLoad();

        return app;
    },
    progress: {
        color: '#EE5A2A',
    },
});
