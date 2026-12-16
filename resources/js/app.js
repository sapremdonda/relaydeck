import '../css/app.css';
import './bootstrap';

import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createPinia } from 'pinia';
import { createApp, h } from 'vue';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';
import { reveal } from './Directives/reveal';
import Icon from './Components/Icon.vue';

const appName = import.meta.env.VITE_APP_NAME || 'RelayDeck';

// Liquid glass: a very faint sheen follows the pointer, but only over small
// glass elements (buttons, cards). Large panels, bars and columns stay still.
const SHEEN_MAX = 420; // px; anything wider or taller never tracks the pointer

document.addEventListener(
    'pointermove',
    (event) => {
        if (event.pointerType !== 'mouse') return;
        const el = event.target.closest?.('.btn-outline, .card-surface, .glass');
        if (!el) return;
        const rect = el.getBoundingClientRect();
        if (rect.width > SHEEN_MAX || rect.height > SHEEN_MAX) return;
        el.style.setProperty('--mx', `${event.clientX - rect.left}px`);
        el.style.setProperty('--my', `${event.clientY - rect.top}px`);
    },
    { passive: true },
);

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob('./Pages/**/*.vue'),
        ),
    setup({ el, App, props, plugin }) {
        return createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(createPinia())
            .use(ZiggyVue)
            .directive('reveal', reveal)
            .component('Icon', Icon)
            .mount(el);
    },
    progress: {
        color: '#EE5A2A',
    },
});
