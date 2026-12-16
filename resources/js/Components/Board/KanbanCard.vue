<script setup>
import { computed } from 'vue';
import { durationSince, formatDate, hoursSince, timeAgo } from '@/Support/format';

const props = defineProps({
    card: { type: Object, required: true },
    pending: { type: Boolean, default: false },
    dragging: { type: Boolean, default: false },
    staleAfterHours: { type: Number, default: 48 },
    readOnly: { type: Boolean, default: false },
    lifting: { type: Boolean, default: false },
    landed: { type: Boolean, default: false },
});

defineEmits(['open', 'pointerdown']);

const checklist = computed(() => props.card.checklist);

// From review onwards progress means "approved", before that it means "uploaded".
const reviewing = computed(() => ['under_review', 'approved', 'live'].includes(props.card.stage));

const progress = computed(() => {
    const { required_total, required_ready, required_approved } = checklist.value;
    if (!required_total) return 100;
    const done = reviewing.value ? required_approved : required_ready;

    return Math.round((done / required_total) * 100);
});

const isStale = computed(
    () => props.card.stage === 'docs_pending' && hoursSince(props.card.stage_changed_at) >= props.staleAfterHours,
);

const readyForReview = computed(
    () =>
        props.card.stage === 'under_review' &&
        checklist.value.required_total > 0 &&
        checklist.value.required_approved === checklist.value.required_total,
);
</script>

<template>
    <article
        :data-card-id="card.id"
        tabindex="0"
        role="button"
        :aria-label="`Open ${card.name}`"
        style="touch-action: manipulation; -webkit-touch-callout: none" class="glass group min-w-0 select-none rounded-xl border border-transparent p-3 transition hover:border-indigo-300 hover:shadow-[0_14px_30px_-18px_rgb(238_90_42/0.55)] focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
        :class="[
            readOnly ? 'cursor-pointer' : 'cursor-grab active:cursor-grabbing',
            dragging ? 'scale-[0.98] border-dashed opacity-40' : '',
            lifting ? 'scale-[1.03] shadow-lg duration-200' : '',
            landed ? 'animate-settle' : '',
            pending ? 'animate-pulse !border-indigo-300' : '',
        ]"
        @click="$emit('open', card.id)"
        @keydown.enter.prevent="$emit('open', card.id)"
        @pointerdown="$emit('pointerdown', $event, card.id)"
        @contextmenu.prevent
        @dragstart.prevent
    >
        <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
                <h3 class="truncate text-sm font-semibold text-gray-900">{{ card.name }}</h3>
                <p class="truncate text-xs text-gray-500">{{ card.company_name || card.email }}</p>
            </div>

            <span
                v-if="checklist.rejected"
                class="shrink-0 rounded-full bg-rose-50 px-2 py-0.5 text-[11px] font-medium text-rose-700 ring-1 ring-inset ring-rose-600/20"
                :title="`${checklist.rejected} ${checklist.rejected === 1 ? 'document was' : 'documents were'} rejected`"
            >
                {{ checklist.rejected }}<span class="lg:hidden xl:inline"> rejected</span>
            </span>
            <span
                v-else-if="readyForReview"
                class="shrink-0 rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-medium text-emerald-700 ring-1 ring-inset ring-emerald-600/20"
            >
                All approved
            </span>
        </div>

        <div class="mt-3">
            <div class="flex items-center justify-between gap-2 text-[11px] text-gray-500">
                <span class="truncate" :title="reviewing ? 'Required documents approved' : 'Required documents uploaded'">
                    <template v-if="reviewing">{{ checklist.required_approved }} of {{ checklist.required_total }} approved</template>
                    <template v-else>{{ checklist.required_ready }} of {{ checklist.required_total }} uploaded</template>
                </span>
                <span class="shrink-0 tabular-nums">{{ progress }}%</span>
            </div>
            <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-gray-100">
                <div
                    class="h-full rounded-full transition-all"
                    :class="progress === 100 ? 'bg-emerald-500' : 'bg-indigo-500'"
                    :style="{ width: `${progress}%` }"
                />
            </div>
        </div>

        <div class="mt-3 flex flex-wrap items-center justify-between gap-x-2 gap-y-0.5 text-[11px]">
            <span :class="isStale ? 'font-medium text-amber-700' : 'text-gray-400'" :title="`In this stage since ${formatDate(card.stage_changed_at)}`">
                <template v-if="isStale">Stuck for {{ durationSince(card.stage_changed_at) }}</template>
                <template v-else>{{ timeAgo(card.stage_changed_at) }}</template>
            </span>
            <span v-if="card.stage === 'invited'" class="text-gray-400">
                {{ card.portal_last_viewed_at ? 'Portal opened' : 'Not opened yet' }}
            </span>
            <span v-else-if="card.last_reminder_sent_at && card.stage === 'docs_pending'" class="text-gray-400">
                Reminded {{ timeAgo(card.last_reminder_sent_at) }}
            </span>
        </div>
    </article>
</template>
