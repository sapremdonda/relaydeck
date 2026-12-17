import axios from 'axios';
import { defineStore } from 'pinia';
import { computed, ref } from 'vue';

/**
 * Kanban board state.
 *
 * Cards live in a normalised map (`cards`) and each column is an ordered list
 * of card ids (`columns`). Moves are applied optimistically: the card jumps
 * columns immediately, the PATCH runs in the background, and if the server
 * rejects the transition the card is put back exactly where it came from.
 *
 * The server is always the authority. The client-side adjacency check only
 * spares a round trip for moves that can never succeed.
 */
export const useKanbanStore = defineStore('kanban', () => {
    // -----------------------------------------------------------------
    // State
    // -----------------------------------------------------------------

    /** @type {import('vue').Ref<Array<{value: string, label: string, description: string, transitions: string[], guarded: boolean}>>} */
    const stages = ref([]);
    const cards = ref({});
    const columns = ref({});

    /** Card ids with a move request in flight; they cannot be dragged again until it settles. */
    const pending = ref({});

    /** Drawer state. */
    const activeClientId = ref(null);
    const detail = ref(null);
    const detailLoading = ref(false);
    const detailBusy = ref(false);

    /** Last rejected move, kept so the UI can offer a force override. */
    const lastError = ref(null);

    const toasts = ref([]);
    let toastSeq = 0;

    /** True when the workspace's trial or subscription has lapsed. */
    const readOnly = ref(false);

    // -----------------------------------------------------------------
    // Getters
    // -----------------------------------------------------------------

    const stageMap = computed(() =>
        Object.fromEntries(stages.value.map((stage) => [stage.value, stage])),
    );

    const cardsIn = (stage) =>
        (columns.value[stage] ?? []).map((id) => cards.value[id]).filter(Boolean);

    const countIn = (stage) => (columns.value[stage] ?? []).length;

    const isPending = (id) => Boolean(pending.value[id]);

    /** Whether the state machine allows dropping this card in `stage`. */
    function canDrop(id, stage) {
        const card = cards.value[id];
        if (!card) return false;
        if (card.stage === stage) return true;

        return stageMap.value[card.stage]?.transitions.includes(stage) ?? false;
    }

    /** Whether the checklist guard is likely to block the move (hint only). */
    function guardWarning(id, stage) {
        const card = cards.value[id];
        if (!card || card.stage === stage) return null;
        const { required_total, required_ready, required_approved } = card.checklist;

        if (stage === 'under_review' && required_ready < required_total) {
            return `${required_total - required_ready} required document(s) missing`;
        }
        if (stage === 'approved' && required_approved < required_total) {
            return `${required_total - required_approved} required document(s) not yet approved`;
        }

        return null;
    }

    // -----------------------------------------------------------------
    // Hydration & local placement helpers
    // -----------------------------------------------------------------

    function hydrate(stageList, clientList) {
        stages.value = stageList;

        const nextCards = {};
        const nextColumns = Object.fromEntries(stageList.map((s) => [s.value, []]));

        [...clientList]
            .sort((a, b) => a.position - b.position || a.id - b.id)
            .forEach((card) => {
                nextCards[card.id] = { ...card };
                (nextColumns[card.stage] ??= []).push(card.id);
            });

        cards.value = nextCards;
        columns.value = nextColumns;
    }

    function locate(id) {
        for (const [stage, ids] of Object.entries(columns.value)) {
            const index = ids.indexOf(id);
            if (index !== -1) return { stage, index };
        }

        return null;
    }

    /**
     * Put a card at `index` in `stage` (index counted without the card itself,
     * matching the server's semantics). A null index appends.
     */
    function placeLocally(id, stage, index = null) {
        const from = locate(id);
        if (from) columns.value[from.stage].splice(from.index, 1);

        const column = (columns.value[stage] ??= []);
        const at = index === null ? column.length : Math.max(0, Math.min(index, column.length));
        column.splice(at, 0, id);

        if (cards.value[id]) cards.value[id].stage = stage;
    }

    function applyServerCard(card) {
        cards.value[card.id] = { ...(cards.value[card.id] ?? {}), ...card };

        const here = locate(card.id);
        if (!here || here.stage !== card.stage) {
            placeLocally(card.id, card.stage, card.position);
        }
    }

    /** Adopt the server's authoritative ordering for one column. */
    function applyColumnOrder({ stage, order }) {
        const known = order.filter((id) => cards.value[id]);

        known.forEach((id) => {
            const here = locate(id);
            if (here && here.stage !== stage) columns.value[here.stage].splice(here.index, 1);
            cards.value[id].stage = stage;
        });

        const leftovers = (columns.value[stage] ?? []).filter((id) => !known.includes(id));
        columns.value[stage] = [...known, ...leftovers];
        columns.value[stage].forEach((id, position) => (cards.value[id].position = position));
    }

    // -----------------------------------------------------------------
    // Moves
    // -----------------------------------------------------------------

    /**
     * Optimistically move a card, then confirm with the server.
     *
     * @returns {Promise<{ok: boolean, error?: object}>}
     */
    async function moveCard(id, toStage, toIndex = null, { forceOverride = false, reason = null } = {}) {
        const card = cards.value[id];
        if (!card || pending.value[id]) return { ok: false };

        if (readOnly.value) {
            lastError.value = { code: 'subscription_required', message: 'The board is read-only until the workspace is subscribed.', clientId: id, to: toStage, blockers: [], canForce: false };
            return { ok: false, error: lastError.value };
        }

        const origin = locate(id);
        if (!origin) return { ok: false };

        if (origin.stage === toStage && (toIndex === null || toIndex === origin.index)) {
            return { ok: true };
        }

        if (!canDrop(id, toStage)) {
            const from = stageMap.value[origin.stage]?.label;
            const to = stageMap.value[toStage]?.label;
            lastError.value = {
                code: 'transition_not_allowed',
                message: `Cards can't move directly from ${from} to ${to}.`,
                clientId: id,
                to: toStage,
                blockers: [],
                canForce: false,
            };

            return { ok: false, error: lastError.value };
        }

        const snapshot = {
            stage: origin.stage,
            index: origin.index,
            stage_changed_at: card.stage_changed_at,
        };

        // Optimistic update.
        placeLocally(id, toStage, toIndex);
        if (toStage !== origin.stage) card.stage_changed_at = new Date().toISOString();
        pending.value[id] = true;

        try {
            const { data } = await axios.patch(route('board.clients.stage', id), {
                stage: toStage,
                position: toIndex,
                force_override: forceOverride,
                override_reason: reason,
            });

            applyServerCard(data.client);
            applyColumnOrder(data.column);
            lastError.value = null;

            if (activeClientId.value === id && toStage !== origin.stage) {
                refreshDetail();
            }

            return { ok: true };
        } catch (error) {
            // Roll back to the exact pre-drag slot.
            placeLocally(id, snapshot.stage, snapshot.index);
            card.stage_changed_at = snapshot.stage_changed_at;

            lastError.value = normaliseError(error, { clientId: id, to: toStage, position: toIndex });

            return { ok: false, error: lastError.value };
        } finally {
            delete pending.value[id];
        }
    }

    /** Retry the last rejected move with the checklist guard overridden. */
    function forceLastMove(reason = null) {
        const failed = lastError.value;
        if (!failed?.canForce) return Promise.resolve({ ok: false });

        return moveCard(failed.clientId, failed.to, failed.position ?? null, { forceOverride: true, reason });
    }

    function clearError() {
        lastError.value = null;
    }

    // -----------------------------------------------------------------
    // Drawer: client detail and checklist actions
    // -----------------------------------------------------------------

    async function openClient(id) {
        activeClientId.value = id;
        detail.value = null;
        detailLoading.value = true;

        try {
            // Keep the skeleton up briefly so the drawer settles in smoothly.
            const [{ data }] = await Promise.all([
                axios.get(route('board.clients.show', id)),
                new Promise((resolve) => setTimeout(resolve, 350)),
            ]);
            if (activeClientId.value === id) applyDetail(data);
        } catch (error) {
            notify(normaliseError(error).message, 'error');
            closeClient();
        } finally {
            detailLoading.value = false;
        }
    }

    function closeClient() {
        activeClientId.value = null;
        detail.value = null;
    }

    async function refreshDetail() {
        if (!activeClientId.value) return;
        const id = activeClientId.value;
        const { data } = await axios.get(route('board.clients.show', id));
        if (activeClientId.value === id) applyDetail(data);
    }

    /** Store the detail payload and mirror its summary onto the board card. */
    function applyDetail(data) {
        detail.value = data;

        if (cards.value[data.id]) {
            const { items, activity, portal, transitions, can, ...summary } = data;
            const stageChanged = cards.value[data.id].stage !== summary.stage;
            Object.assign(cards.value[data.id], summary);

            // Server-side automation (e.g. a rejection reopening the card) moved it.
            if (stageChanged) placeLocally(data.id, summary.stage, summary.position);
        }
    }

    async function runDetailAction(request, successMessage) {
        detailBusy.value = true;

        try {
            const { data } = await request();
            applyDetail(data);
            if (successMessage) notify(successMessage, 'success');

            return { ok: true };
        } catch (error) {
            const normalised = normaliseError(error);
            notify(normalised.message, 'error');

            return { ok: false, error: normalised };
        } finally {
            detailBusy.value = false;
        }
    }

    const approveItem = (itemId) =>
        runDetailAction(
            () => axios.post(route('board.items.approve', [activeClientId.value, itemId])),
            'Document approved.',
        );

    const rejectItem = (itemId, note) =>
        runDetailAction(
            () => axios.post(route('board.items.reject', [activeClientId.value, itemId]), { note }),
            'Document rejected. The client has been asked to re-upload.',
        );

    const addItem = (payload) =>
        runDetailAction(
            () => axios.post(route('board.items.store', activeClientId.value), payload),
            'Checklist item added.',
        );

    const removeItem = (itemId) =>
        runDetailAction(
            () => axios.delete(route('board.items.destroy', [activeClientId.value, itemId])),
            'Checklist item removed.',
        );

    const updateClient = (payload) =>
        runDetailAction(
            () => axios.patch(route('board.clients.update', activeClientId.value), payload),
            'Client details saved.',
        );

    /** Upload a file on the client's behalf. `onProgress` receives 0–100. */
    const uploadItem = (itemId, file, onProgress = () => {}) => {
        const data = new FormData();
        data.append('file', file);

        return runDetailAction(
            () =>
                axios.post(route('board.items.upload', [activeClientId.value, itemId]), data, {
                    onUploadProgress: (event) => event.total && onProgress(Math.round((event.loaded / event.total) * 100)),
                }),
            `"${file.name}" uploaded.`,
        );
    };

    const resendPortalLink = (rotate = false) =>
        runDetailAction(
            () => axios.post(route('board.clients.portal-link', activeClientId.value), { rotate }),
            rotate ? 'New portal link generated and sent.' : 'Portal link re-sent.',
        );

    // -----------------------------------------------------------------
    // Toasts & errors
    // -----------------------------------------------------------------

    function notify(message, type = 'info', timeout = 5000) {
        const id = ++toastSeq;
        toasts.value.push({ id, message, type });
        if (timeout) setTimeout(() => dismissToast(id), timeout);
    }

    function dismissToast(id) {
        toasts.value = toasts.value.filter((toast) => toast.id !== id);
    }

    function normaliseError(error, context = {}) {
        const response = error?.response;
        const data = response?.data ?? {};

        let message = data.message;
        if (!response) message = 'Network error: the change was not saved.';
        else if (response.status === 403) message = data.message || 'You are not allowed to do that.';
        else if (response.status === 419) message = 'Your session expired. Please refresh the page.';
        else if (response.status === 422 && data.errors) message = Object.values(data.errors).flat()[0];
        else if (response.status >= 500) message = 'Something went wrong on our side. Please try again.';

        return {
            code: data.code ?? `http_${response?.status ?? 0}`,
            message: message || 'The request failed.',
            blockers: data.blockers ?? [],
            canForce: Boolean(data.can_force),
            ...context,
        };
    }

    return {
        // state
        stages,
        cards,
        columns,
        pending,
        activeClientId,
        detail,
        detailLoading,
        detailBusy,
        lastError,
        toasts,
        readOnly,
        // getters
        stageMap,
        cardsIn,
        countIn,
        isPending,
        canDrop,
        guardWarning,
        // actions
        hydrate,
        moveCard,
        forceLastMove,
        clearError,
        openClient,
        closeClient,
        refreshDetail,
        approveItem,
        rejectItem,
        addItem,
        removeItem,
        updateClient,
        uploadItem,
        resendPortalLink,
        notify,
        dismissToast,
    };
});
