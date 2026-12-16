/**
 * RelayDeck tooltips.
 *
 * Replaces the browser's native `title` tooltip everywhere. Any element with a
 * `title` (or `data-tooltip`) gets a small themed tooltip instead: the title is
 * moved to `data-tooltip` the moment the pointer arrives, before the browser
 * would show its own. Works with keyboard focus too; ignored on touch.
 */
const SHOW_DELAY = 350;
const GAP = 8;

let tip = null;
let current = null;
let timer = null;

function ensureTip() {
    if (tip) return tip;
    tip = document.createElement('div');
    tip.id = 'rd-tooltip';
    tip.setAttribute('role', 'tooltip');
    tip.className = 'rd-tooltip';
    document.body.appendChild(tip);
    return tip;
}

/** Find the element carrying a tooltip and adopt its native title. */
function tooltipTarget(node) {
    const el = node?.closest?.('[title], [data-tooltip]');
    if (!el) return null;
    if (el.hasAttribute('title')) {
        const text = el.getAttribute('title');
        el.removeAttribute('title');
        if (text) el.dataset.tooltip = text;
    }
    return el.dataset.tooltip ? el : null;
}

function position() {
    if (!current || !tip) return;
    const r = current.getBoundingClientRect();
    const t = tip.getBoundingClientRect();
    let top = r.top - t.height - GAP;
    let placement = 'top';
    if (top < 8) {
        top = r.bottom + GAP;
        placement = 'bottom';
    }
    let left = r.left + r.width / 2 - t.width / 2;
    left = Math.max(8, Math.min(left, window.innerWidth - t.width - 8));
    const arrow = r.left + r.width / 2 - left;
    tip.style.transform = `translate3d(${Math.round(left)}px, ${Math.round(top)}px, 0)`;
    tip.style.setProperty('--arrow-x', `${Math.round(arrow)}px`);
    tip.dataset.placement = placement;
}

function show(el, immediate = false) {
    clearTimeout(timer);
    current = el;
    timer = setTimeout(() => {
        if (current !== el || !document.contains(el)) return;
        const node = ensureTip();
        node.textContent = el.dataset.tooltip;
        node.classList.remove('is-visible');
        position();
        el.setAttribute('aria-describedby', 'rd-tooltip');
        requestAnimationFrame(() => node.classList.add('is-visible'));
    }, immediate ? 0 : SHOW_DELAY);
}

function hide() {
    clearTimeout(timer);
    current?.removeAttribute('aria-describedby');
    current = null;
    tip?.classList.remove('is-visible');
}

export function installTooltips() {
    document.addEventListener(
        'pointerover',
        (event) => {
            if (event.pointerType === 'touch') return;
            const el = tooltipTarget(event.target);
            if (el && el !== current) show(el);
            else if (!el && current && !current.contains(event.target)) hide();
        },
        { passive: true },
    );

    document.addEventListener('pointerout', (event) => {
        if (current && !current.contains(event.relatedTarget)) hide();
    });

    document.addEventListener('focusin', (event) => {
        if (!event.target.matches?.(':focus-visible')) return;
        const el = tooltipTarget(event.target);
        if (el) show(el, true);
    });

    document.addEventListener('focusout', hide);
    document.addEventListener('pointerdown', hide, { passive: true });
    document.addEventListener('keydown', (event) => event.key === 'Escape' && hide());
    window.addEventListener('scroll', hide, { passive: true, capture: true });
}
