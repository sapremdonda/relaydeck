<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Modal from '@/Components/Modal.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import ClientDrawer from '@/Components/Board/ClientDrawer.vue';
import KanbanCard from '@/Components/Board/KanbanCard.vue';
import NewClientModal from '@/Components/Board/NewClientModal.vue';
import { useCardDrag } from '@/Composables/useCardDrag';
import { useKanbanStore } from '@/Stores/useKanbanStore';
import { STAGE_ACCENT, hoursSince } from '@/Support/format';

const props = defineProps({
    workspace: { type: Object, required: true },
    stages: { type: Array, required: true },
    clients: { type: Array, required: true },
    defaultChecklist: { type: Array, default: () => [] },
    focusClientId: { type: Number, default: null },
    staleAfterHours: { type: Number, default: 48 },
    can: { type: Object, default: () => ({}) },
    readOnly: { type: Boolean, default: false },
});

const store = useKanbanStore();
const page = usePage();

watch(() => props.readOnly, (value) => (store.readOnly = value), { immediate: true });

// Re-hydrate whenever Inertia hands us fresh props (after create / delete).
watch(() => props.clients, (clients) => store.hydrate(props.stages, clients), { immediate: true });

// ---------------------------------------------------------------------
// Search
// ---------------------------------------------------------------------

const search = ref('');
const needle = computed(() => search.value.trim().toLowerCase());

// ---------------------------------------------------------------------
// "Needs attention" quick filters
// ---------------------------------------------------------------------

const ATTENTION = [
    {
        key: 'review',
        label: 'Waiting for your review',
        tone: 'sky',
        test: (card) => card.stage === 'under_review' && card.checklist.required_approved < card.checklist.required_total,
    },
    {
        key: 'stuck',
        label: 'Stuck on documents',
        tone: 'amber',
        test: (card) => card.stage === 'docs_pending' && hoursSince(card.stage_changed_at) >= props.staleAfterHours,
    },
    {
        key: 'rejected',
        label: 'Waiting on a re-upload',
        tone: 'rose',
        test: (card) => card.checklist.rejected > 0 && !['approved', 'live'].includes(card.stage),
    },
];

const TONE = {
    sky: { idle: 'bg-sky-50 text-sky-800 ring-sky-600/20 hover:bg-sky-100', active: 'bg-sky-600 text-white ring-sky-600' },
    amber: { idle: 'bg-amber-50 text-amber-800 ring-amber-600/20 hover:bg-amber-100', active: 'bg-amber-500 text-white ring-amber-500' },
    rose: { idle: 'bg-rose-50 text-rose-800 ring-rose-600/20 hover:bg-rose-100', active: 'bg-rose-600 text-white ring-rose-600' },
};

const activeFilter = ref(null);
const allCards = computed(() => Object.values(store.cards));
const attention = computed(() =>
    ATTENTION.map((filter) => ({ ...filter, count: allCards.value.filter(filter.test).length })),
);
const hasClients = computed(() => allCards.value.length > 0);

function toggleFilter(key) {
    activeFilter.value = activeFilter.value === key ? null : key;
}

function visibleCards(stage) {
    let cards = store.cardsIn(stage);

    if (activeFilter.value) {
        const filter = ATTENTION.find((f) => f.key === activeFilter.value);
        cards = cards.filter(filter.test);
    }

    if (!needle.value) return cards;

    return cards.filter((card) =>
        [card.name, card.company_name, card.email].some((v) => v?.toLowerCase().includes(needle.value)),
    );
}

// ---------------------------------------------------------------------
// Drag and drop (pointer events: mouse, pen and touch)
// ---------------------------------------------------------------------

const scroller = ref(null);

const { drag, target: dropTarget, pressing, onPointerDown, shouldIgnoreClick } = useCardDrag({
    scroller,
    canStart: (id) => !props.readOnly && !store.isPending(id),
    canDrop: (id, stage) => store.canDrop(id, stage),
    onDrop: (id, stage, beforeId) => {
        // Translate "drop before card X" into an index in the full column (which
        // may contain cards hidden by the search filter), excluding the dragged card.
        const column = (store.columns[stage] ?? []).filter((cardId) => cardId !== id);
        const index = beforeId !== null ? column.indexOf(beforeId) : column.length;

        requestMove(id, stage, index === -1 ? column.length : index);
    },
});

const draggingId = computed(() => drag.value?.id ?? null);
const draggingCard = computed(() => (draggingId.value ? store.cards[draggingId.value] : null));

function openCard(id) {
    if (!shouldIgnoreClick()) store.openClient(id);
}

/** Briefly highlight a card after it lands in a new column. */
const justMoved = ref(null);

function columnState(stage) {
    if (!draggingCard.value) return 'idle';
    if (draggingCard.value.stage === stage) return 'origin';
    if (!store.canDrop(draggingId.value, stage)) return 'blocked';

    return store.guardWarning(draggingId.value, stage) ? 'warning' : 'allowed';
}

// ---------------------------------------------------------------------
// Moves (drag, drawer buttons) and the force-override dialog
// ---------------------------------------------------------------------

const forceDialog = ref(false);
const overrideReason = ref('');
const forcing = ref(false);

async function requestMove(id, to, index = null) {
    const result = await store.moveCard(id, to, index);

    if (result.ok) {
        justMoved.value = id;
        setTimeout(() => justMoved.value === id && (justMoved.value = null), 1000);
        const card = store.cards[id];
        if (card && result.ok && card.stage === to) {
            const label = store.stageMap[to]?.label;
            store.notify(`${card.name} moved to ${label}.`, 'success', 2500);
        }
        return;
    }

    if (result.error?.code === 'checklist_incomplete') {
        overrideReason.value = '';
        forceDialog.value = true;
    } else if (result.error) {
        store.notify(result.error.message, 'error');
    }
}

async function confirmForce() {
    forcing.value = true;
    const result = await store.forceLastMove(overrideReason.value.trim() || null);
    forcing.value = false;
    forceDialog.value = false;

    if (!result.ok && store.lastError) store.notify(store.lastError.message, 'error');
}

function closeForceDialog() {
    forceDialog.value = false;
    store.clearError();
}

// ---------------------------------------------------------------------
// Misc: new client modal, flash messages, deep links, keyboard
// ---------------------------------------------------------------------

const showNewClient = ref(false);

watch(
    () => page.props.flash,
    (flash) => {
        if (flash?.success) store.notify(flash.success, 'success');
        if (flash?.error) store.notify(flash.error, 'error');
    },
    { immediate: true },
);

function onKeydown(event) {
    if (event.key === 'Escape' && store.activeClientId && !forceDialog.value) store.closeClient();
}

onMounted(() => {
    window.addEventListener('keydown', onKeydown);
    if (props.focusClientId && store.cards[props.focusClientId]) store.openClient(props.focusClientId);
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKeydown);
    store.closeClient();
});

const COLUMN_RING = {
    allowed: 'ring-2 ring-emerald-400 bg-emerald-50/50',
    warning: 'ring-2 ring-amber-400 bg-amber-50/50',
    blocked: 'opacity-50',
    origin: '',
    idle: '',
};

const TOAST_CLASSES = {
    success: 'bg-emerald-600',
    error: 'bg-rose-600',
    info: 'bg-ink',
};
</script>

<template>
    <Head title="Onboarding board" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="text-xl font-semibold leading-tight text-gray-900">Client onboarding</h1>
                    <p class="text-sm text-gray-500">
                        {{ clients.length }} {{ clients.length === 1 ? 'client' : 'clients' }} in {{ workspace.name }}
                    </p>
                </div>
                <div class="flex items-center gap-3">
                    <label class="relative">
                        <span class="sr-only">Search clients</span>
                        <input
                            v-model="search"
                            type="search"
                            placeholder="Search clients…"
                            class="w-56 rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        />
                    </label>
                    <PrimaryButton v-if="!readOnly" type="button" @click="showNewClient = true">New client</PrimaryButton>
                </div>
            </div>
        </template>

        <div class="mx-auto max-w-screen-2xl px-4 py-6 sm:px-6 xl:px-8">
            <!-- First run -->
            <section v-if="!hasClients" class="glass mb-6 rounded-3xl p-6 sm:p-8">
                <h2 class="text-lg font-semibold text-gray-900">Welcome to RelayDeck</h2>
                <p class="mt-1 max-w-2xl text-sm text-gray-600">
                    Add a client and they'll get a private link to upload the documents you need. No account or password required on their side.
                    The board below then keeps itself up to date as they go.
                </p>
                <ol class="mt-5 grid gap-4 text-sm sm:grid-cols-3">
                    <li class="rounded-lg bg-gray-50 p-4">
                        <span class="text-xs font-semibold text-indigo-600">1</span>
                        <p class="mt-1 font-medium text-gray-900">Add a client</p>
                        <p class="mt-0.5 text-gray-600">Choose which documents to request. Mark the ones that are required.</p>
                    </li>
                    <li class="rounded-lg bg-gray-50 p-4">
                        <span class="text-xs font-semibold text-indigo-600">2</span>
                        <p class="mt-1 font-medium text-gray-900">They upload</p>
                        <p class="mt-0.5 text-gray-600">From any device. RelayDeck sends a reminder if they go quiet for 48 hours.</p>
                    </li>
                    <li class="rounded-lg bg-gray-50 p-4">
                        <span class="text-xs font-semibold text-indigo-600">3</span>
                        <p class="mt-1 font-medium text-gray-900">You review</p>
                        <p class="mt-0.5 text-gray-600">The card lands in Under Review by itself. Approve each file, or reject it with a note.</p>
                    </li>
                </ol>
                <div class="mt-6 flex flex-wrap items-center gap-4">
                    <PrimaryButton v-if="!readOnly" type="button" @click="showNewClient = true">Add your first client</PrimaryButton>
                    <Link :href="route('team.index')" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">or invite a teammate</Link>
                </div>
            </section>

            <!-- Needs attention -->
            <div v-else class="mb-4 flex flex-wrap items-center gap-2 text-sm">
                <template v-if="attention.some((a) => a.count) || activeFilter">
                    <span class="mr-1 text-gray-500">Needs attention:</span>
                    <template v-for="item in attention" :key="item.key">
                        <button
                            v-if="item.count || activeFilter === item.key"
                            type="button"
                            class="rounded-full px-3 py-1 text-xs font-medium ring-1 ring-inset transition"
                            :class="activeFilter === item.key ? TONE[item.tone].active : TONE[item.tone].idle"
                            :aria-pressed="activeFilter === item.key"
                            @click="toggleFilter(item.key)"
                        >
                            {{ item.count }} {{ item.label.toLowerCase() }}
                        </button>
                    </template>
                    <button v-if="activeFilter" type="button" class="ml-1 text-xs text-gray-500 underline hover:text-gray-700" @click="activeFilter = null">
                        Show all
                    </button>
                </template>
                <span v-else class="flex items-center gap-1.5 text-gray-500"><Icon name="check" class="h-4 w-4 text-emerald-600" />All caught up. Nothing needs your attention right now.</span>
            </div>

            <div ref="scroller" class="grid grid-cols-1 gap-3 pb-4 md:grid-cols-3 lg:grid-cols-5 xl:gap-4">
                <section
                    v-for="stage in store.stages"
                    :key="stage.value"
                    class="glass-faint flex min-w-0 flex-col rounded-2xl transition lg:min-h-[calc(100vh-19rem)]"
:class="[COLUMN_RING[columnState(stage.value)], dropTarget?.stage === stage.value ? '!bg-indigo-50 ring-indigo-500' : '']"
                    :aria-label="`${stage.label} column`"
                    :data-stage="stage.value"
                >
                    <header class="flex items-center justify-between gap-1.5 px-3 pb-2 pt-3 lg:px-2.5 xl:px-3" :title="stage.description">
                        <div class="flex min-w-0 items-center gap-2 lg:gap-1.5 xl:gap-2">
                            <span class="h-2.5 w-2.5 rounded-full" :class="STAGE_ACCENT[stage.value]" />
                            <h2 class="truncate text-sm font-semibold text-gray-800 lg:text-[13px] xl:text-sm">{{ stage.label }}</h2>
                            <span class="shrink-0 rounded-full bg-surface px-2 text-xs font-medium text-gray-500 ring-1 ring-gray-200">
                                {{ store.countIn(stage.value) }}
                            </span>
                        </div>
                        <span
                            v-if="stage.guarded"
                            class="shrink-0 text-gray-400"
                            title="Guarded: cards can only enter when the checklist is complete"
                        >
                            <Icon name="lock" class="h-3.5 w-3.5" />
                            <span class="sr-only">Guarded stage</span>
                        </span>
                    </header>

                    <p
                        v-if="draggingCard && columnState(stage.value) === 'warning'"
                        class="mx-3 mb-2 rounded-md bg-amber-100 px-2 py-1 text-[11px] text-amber-800"
                    >
                        {{ store.guardWarning(draggingId, stage.value) }}
                    </p>

                    <div class="flex min-h-[6rem] flex-1 flex-col gap-2 px-2.5 pb-2.5 xl:px-3 xl:pb-3">
                        <template v-for="card in visibleCards(stage.value)" :key="card.id">
                            <div
                                v-if="dropTarget?.stage === stage.value && dropTarget.beforeId === card.id"
                                class="h-1 animate-pop-in rounded-full bg-indigo-500"
                            />
                            <KanbanCard
                                :card="card"
                                :read-only="readOnly"
                                :pending="store.isPending(card.id)"
                                :dragging="draggingId === card.id"
                                :lifting="pressing === card.id"
                                :landed="justMoved === card.id"
                                :stale-after-hours="staleAfterHours"
                                @open="openCard"
                                @pointerdown="onPointerDown"
                            />
                        </template>

                        <div
                            v-if="dropTarget?.stage === stage.value && dropTarget.beforeId === null"
                            class="h-1 animate-pop-in rounded-full bg-indigo-500"
                        />

                        <p
                            v-if="!visibleCards(stage.value).length"
                            class="flex flex-1 items-center justify-center rounded-lg border border-dashed border-gray-200 p-4 text-center text-xs text-gray-400"
                        >
                            {{ needle || activeFilter ? 'No matches' : stage.description }}
                        </p>
                    </div>
                </section>
            </div>
        </div>

        <!-- Floating copy of the card being dragged -->
        <Teleport to="body">
            <div
                v-if="drag && draggingCard"
                class="pointer-events-none fixed left-0 top-0 z-[70]"
                :style="{ width: `${drag.width}px`, transform: `translate3d(${drag.x - drag.offsetX}px, ${drag.y - drag.offsetY}px, 0)` }"
            >
                <div class="rotate-2 scale-105 rounded-lg shadow-2xl ring-2 ring-indigo-500 transition-transform">
                    <KanbanCard :card="draggingCard" :stale-after-hours="staleAfterHours" />
                </div>
            </div>
        </Teleport>

        <ClientDrawer @request-move="({ id, to }) => requestMove(id, to)" />

        <NewClientModal :show="showNewClient" :default-checklist="defaultChecklist" @close="showNewClient = false" />

        <!-- Checklist guard dialog -->
        <Modal :show="forceDialog" max-width="md" @close="closeForceDialog">
            <div v-if="store.lastError" class="p-6">
                <h2 class="text-lg font-semibold text-gray-900">Checklist incomplete</h2>
                <p class="mt-2 text-sm text-gray-600">{{ store.lastError.message }}</p>

                <ul class="mt-3 space-y-1">
                    <li v-for="blocker in store.lastError.blockers" :key="blocker.id" class="flex items-center justify-between rounded-md bg-gray-50 px-3 py-1.5 text-sm">
                        <span class="text-gray-800">{{ blocker.title }}</span>
                        <span class="text-xs capitalize text-gray-500">{{ blocker.status }}</span>
                    </li>
                </ul>

                <template v-if="store.lastError.canForce">
                    <label for="override-reason" class="mt-5 block text-sm font-medium text-gray-700">
                        Reason for overriding (recorded in the activity log)
                    </label>
                    <textarea
                        id="override-reason"
                        v-model="overrideReason"
                        rows="2"
                        maxlength="500"
                        class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        placeholder="e.g. Originals received in person"
                    />
                </template>
                <p v-else class="mt-5 text-sm text-gray-500">Only the workspace owner can override the checklist guard.</p>

                <div class="mt-6 flex justify-end gap-3">
                    <SecondaryButton type="button" @click="closeForceDialog">Cancel</SecondaryButton>
                    <button
                        v-if="store.lastError.canForce"
                        type="button"
                        class="inline-flex items-center rounded-md bg-amber-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-amber-500 disabled:opacity-50"
                        :disabled="forcing"
                        @click="confirmForce"
                    >
                        Move anyway
                    </button>
                </div>
            </div>
        </Modal>

        <!-- Toasts -->
        <div class="pointer-events-none fixed bottom-4 right-4 z-[60] flex w-80 flex-col gap-2" aria-live="polite">
            <TransitionGroup
                enter-active-class="transition duration-200 ease-out"
                enter-from-class="translate-y-2 opacity-0"
                leave-active-class="transition duration-150 ease-in"
                leave-to-class="opacity-0"
            >
                <div
                    v-for="toast in store.toasts"
                    :key="toast.id"
                    class="pointer-events-auto flex items-start justify-between gap-3 rounded-lg px-4 py-3 text-sm text-white shadow-lg"
                    :class="TOAST_CLASSES[toast.type]"
                >
                    <span>{{ toast.message }}</span>
                    <button type="button" class="text-white/70 hover:text-white" aria-label="Dismiss" title="Dismiss" @click="store.dismissToast(toast.id)"><Icon name="x" class="h-4 w-4" /></button>
                </div>
            </TransitionGroup>
        </div>
    </AuthenticatedLayout>
</template>
