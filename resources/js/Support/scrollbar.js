/**
 * RelayDeck's own page scrollbar.
 *
 * The browser's page scrollbar is hidden (see app.css) and replaced by a slim
 * overlay bar: it floats above the content (so it never takes width), shows
 * while scrolling or when the pointer nears the right edge, fades when idle,
 * widens on hover, can be dragged, and clicking the track pages up / down.
 * Native scrolling (wheel, trackpad, keyboard, touch) is untouched. Touch
 * devices keep their own overlay bar, so this is mouse/trackpad only.
 */
const HIDE_AFTER = 1100; // ms of inactivity before fading out
const EDGE = 18; // px from the right edge that reveals the bar
const MIN_THUMB = 36;

export function installScrollbar() {
    if (window.matchMedia('(pointer: coarse)').matches) return;

    const track = document.createElement('div');
    track.className = 'rd-scrollbar';
    track.setAttribute('aria-hidden', 'true');
    const thumb = document.createElement('div');
    thumb.className = 'rd-scrollbar-thumb';
    track.appendChild(thumb);
    document.body.appendChild(track);

    const root = document.documentElement;
    let frame = null;
    let hideTimer = null;
    let dragging = null;
    let thumbHeight = 0;
    let travel = 0;

    function measure() {
        const view = window.innerHeight;
        const content = root.scrollHeight;
        const scrollable = content - view;

        track.classList.toggle('is-disabled', scrollable <= 1 || document.body.style.overflow === 'hidden');
        if (scrollable <= 1) return;

        const trackHeight = track.clientHeight;
        thumbHeight = Math.max(MIN_THUMB, Math.round((view / content) * trackHeight));
        travel = trackHeight - thumbHeight;
        thumb.style.height = `${thumbHeight}px`;
        thumb.style.transform = `translateY(${Math.round((window.scrollY / scrollable) * travel)}px)`;
    }

    function schedule() {
        if (frame === null) frame = requestAnimationFrame(() => {
            frame = null;
            measure();
        });
    }

    function reveal() {
        track.classList.add('is-visible');
        clearTimeout(hideTimer);
        hideTimer = setTimeout(() => {
            if (!dragging && !track.matches(':hover')) track.classList.remove('is-visible');
        }, HIDE_AFTER);
    }

    window.addEventListener('scroll', () => {
        schedule();
        reveal();
    }, { passive: true });
    window.addEventListener('resize', schedule, { passive: true });
    // Content height changes (page navigations, drawers, lazy content).
    new ResizeObserver(schedule).observe(document.body);
    // Modals lock scrolling by setting body overflow; watch for that.
    new MutationObserver(schedule).observe(document.body, { attributes: true, attributeFilter: ['style'] });

    document.addEventListener('pointermove', (event) => {
        if (event.pointerType === 'mouse' && window.innerWidth - event.clientX < EDGE) reveal();
    }, { passive: true });

    track.addEventListener('pointerleave', () => !dragging && reveal());

    // Drag the thumb.
    thumb.addEventListener('pointerdown', (event) => {
        if (event.button !== 0) return;
        event.preventDefault();
        thumb.setPointerCapture(event.pointerId);
        dragging = { startY: event.clientY, startScroll: window.scrollY };
        track.classList.add('is-dragging', 'is-visible');
    });

    thumb.addEventListener('pointermove', (event) => {
        if (!dragging || travel <= 0) return;
        const scrollable = root.scrollHeight - window.innerHeight;
        window.scrollTo({ top: dragging.startScroll + ((event.clientY - dragging.startY) / travel) * scrollable, behavior: 'instant' });
    });

    const endDrag = () => {
        dragging = null;
        track.classList.remove('is-dragging');
        reveal();
    };
    thumb.addEventListener('pointerup', endDrag);
    thumb.addEventListener('pointercancel', endDrag);

    // Click the track: page up / down towards the click.
    track.addEventListener('pointerdown', (event) => {
        if (event.target !== track || event.button !== 0) return;
        const thumbTop = thumb.getBoundingClientRect().top;
        const direction = event.clientY < thumbTop ? -1 : 1;
        window.scrollBy({ top: direction * window.innerHeight * 0.85, behavior: 'smooth' });
    });

    measure();
}
