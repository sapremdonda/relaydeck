<script setup>
import { computed, ref } from 'vue';
import { useLoop } from '@/Composables/useLoop';

const root = ref(null);
const { step } = useLoop(5, { interval: 1500, el: root });

const EVENTS = [
    { who: 'P', color: 'bg-accent', text: 'Priya added Karan Singh' },
    { who: 'K', color: 'bg-amber-400', text: 'Karan uploaded 3 documents' },
    { who: 'R', color: 'bg-gray-400', text: 'RelayDeck moved the card to review' },
    { who: 'S', color: 'bg-sky-500', text: 'Sam approved every document' },
    { who: 'P', color: 'bg-accent', text: 'Priya moved the card to Live' },
];

const visible = computed(() => EVENTS.slice(0, step.value + 1).reverse());
</script>

<template>
    <div ref="root" class="mx-auto w-full max-w-sm rounded-2xl border border-gray-200 bg-white p-5">
        <div class="flex items-center justify-between">
            <p class="eyebrow text-gray-400">Activity</p>
            <div class="flex -space-x-2">
                <span v-for="(c, i) in ['bg-accent', 'bg-sky-500', 'bg-ink']" :key="i" class="h-7 w-7 rounded-full border-2 border-white" :class="c" />
            </div>
        </div>
        <TransitionGroup tag="ul" class="mt-4 space-y-2.5" move-class="transition duration-300" enter-active-class="transition duration-300 ease-out" enter-from-class="-translate-y-2 opacity-0">
            <li v-for="event in visible" :key="event.text" class="flex items-center gap-3 text-sm text-gray-700">
                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-[11px] font-semibold text-white" :class="event.color">{{ event.who }}</span>
                {{ event.text }}
            </li>
        </TransitionGroup>
    </div>
</template>
