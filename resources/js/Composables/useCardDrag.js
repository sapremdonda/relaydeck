import { onBeforeUnmount, ref } from 'vue';

const LONG_PRESS_MS = 260;
const TOUCH_SLOP = 8; // px a finger may wander before we treat it as a scroll
const MOUSE_SLOP = 5; // px the mouse must move before a click becomes a drag
const EDGE = 64; // px from an edge where auto-scroll kicks in
const MAX_SPEED = 18; // px per frame

/**
 * Pointer-based drag and drop for Kanban cards that works with a mouse, a pen
 * and touch screens.
 *
 *  - Mouse/pen: press and move a few pixels to pick a card up; a plain click
 *    still opens it.
 *  - Touch: press and hold briefly to pick a card up, so ordinary swipes keep
 *    scrolling the page and the board.
 *
 * While dragging, a floating copy of the card follows the pointer, the board
 * scrolls near the edges, and `target` reports the column (`stage`) and the
 * card the drop would land before (`beforeId`, or null for the end).
 *
 * Columns must carry `data-stage`, cards `data-card-id`.
 *
 * @param {{ canStart: (id: number) => boolean, canDrop: (id: number, stage: string) => boolean,
 *           onDrop: (id: number, stage: string, beforeId: number|null) => void,
 *           scroller: import('vue').Ref<HTMLElement|null> }} options
 */
export function useCardDrag({ canStart, canDrop, onDrop, scroller }) {
    /** { id, x, y, offsetX, offsetY, width } while a card is being dragged. */
    const drag = ref(null);
    /** { stage, beforeId } under the pointer, when that stage accepts the card. */
    const target = ref(null);
    /** Card id being pressed on a touch screen (for the "lifting" animation). */
    const pressing = ref(null);

    let pending = null;
    let frame = null;
    let pointer = { x: 0, y: 0 };
    let suppressClick = false;

    function onPointerDown(event, id) {
        if (event.button !== 0 || !canStart(id)) return;

        const el = event.currentTarget;
        const rect = el.getBoundingClientRect();

        pending = {
            id,
            el,
            type: event.pointerType,
            startX: event.clientX,
            startY: event.clientY,
            offsetX: event.clientX - rect.left,
            offsetY: event.clientY - rect.top,
            width: rect.width,
            timer: null,
        };
        pointer = { x: event.clientX, y: event.clientY };

        if (event.pointerType === 'touch') {
            pressing.value = id;
            pending.timer = setTimeout(() => begin(), LONG_PRESS_MS);
        }

        window.addEventListener('pointermove', onPointerMove, { passive: true });
        window.addEventListener('pointerup', onPointerUp);
        window.addEventListener('pointercancel', cancel);
        // Once a touch drag has started, stop the browser from scrolling the page.
        window.addEventListener('touchmove', blockTouchScroll, { passive: false });
    }

    function begin() {
        if (!pending) return;

        drag.value = {
            id: pending.id,
            x: pointer.x,
            y: pointer.y,
            offsetX: pending.offsetX,
            offsetY: pending.offsetY,
            width: pending.width,
        };
        pressing.value = null;
        navigator.vibrate?.(12);
        document.body.classList.add('select-none');
        hitTest();
        frame = requestAnimationFrame(autoScroll);
    }

    function onPointerMove(event) {
        pointer = { x: event.clientX, y: event.clientY };

        if (!drag.value) {
            if (!pending) return;
            const distance = Math.hypot(event.clientX - pending.startX, event.clientY - pending.startY);

            if (pending.type === 'touch') {
                // Moved before the long press finished: the user is scrolling.
                if (distance > TOUCH_SLOP) cleanup();
            } else if (distance > MOUSE_SLOP) {
                begin();
            }
            return;
        }

        drag.value.x = event.clientX;
        drag.value.y = event.clientY;
        hitTest();
    }

    function onPointerUp() {
        if (drag.value) {
            const { id } = drag.value;
            const drop = target.value;
            suppressClick = true;
            setTimeout(() => (suppressClick = false), 0);
            cleanup();

            if (drop) onDrop(id, drop.stage, drop.beforeId);
            return;
        }

        cleanup();
    }

    function cancel() {
        cleanup();
    }

    function blockTouchScroll(event) {
        if (drag.value) event.preventDefault();
    }

    /** Work out which column and slot the pointer is over. */
    function hitTest() {
        const id = drag.value?.id;
        const hit = document.elementFromPoint(pointer.x, pointer.y);
        const column = hit?.closest?.('[data-stage]');

        if (!column || !canDrop(id, column.dataset.stage)) {
            target.value = null;
            return;
        }

        const cards = [...column.querySelectorAll('[data-card-id]')].filter((el) => Number(el.dataset.cardId) !== id);
        const before = cards.find((el) => {
            const rect = el.getBoundingClientRect();
            return pointer.y < rect.top + rect.height / 2;
        });

        target.value = { stage: column.dataset.stage, beforeId: before ? Number(before.dataset.cardId) : null };
    }

    /** Scroll the board sideways and the page vertically near the edges. */
    function autoScroll() {
        if (!drag.value) return;

        const speed = (distance) => Math.ceil(((EDGE - distance) / EDGE) * MAX_SPEED);
        let scrolled = false;

        const board = scroller?.value;
        if (board) {
            const rect = board.getBoundingClientRect();
            if (pointer.x < rect.left + EDGE && board.scrollLeft > 0) {
                board.scrollLeft -= speed(pointer.x - rect.left);
                scrolled = true;
            } else if (pointer.x > rect.right - EDGE && board.scrollLeft < board.scrollWidth - board.clientWidth) {
                board.scrollLeft += speed(rect.right - pointer.x);
                scrolled = true;
            }
        }

        if (pointer.y < EDGE && window.scrollY > 0) {
            window.scrollBy(0, -speed(pointer.y));
            scrolled = true;
        } else if (pointer.y > window.innerHeight - EDGE) {
            window.scrollBy(0, speed(window.innerHeight - pointer.y));
            scrolled = true;
        }

        if (scrolled) hitTest();
        frame = requestAnimationFrame(autoScroll);
    }

    function cleanup() {
        clearTimeout(pending?.timer);
        cancelAnimationFrame(frame);
        pending = null;
        drag.value = null;
        target.value = null;
        pressing.value = null;
        document.body.classList.remove('select-none');
        window.removeEventListener('pointermove', onPointerMove);
        window.removeEventListener('pointerup', onPointerUp);
        window.removeEventListener('pointercancel', cancel);
        window.removeEventListener('touchmove', blockTouchScroll);
    }

    /** True right after a drop, so the card's click handler can ignore it. */
    const shouldIgnoreClick = () => suppressClick;

    onBeforeUnmount(cleanup);

    return { drag, target, pressing, onPointerDown, shouldIgnoreClick };
}
