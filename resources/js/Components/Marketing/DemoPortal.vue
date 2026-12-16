<script setup>
import { ref } from 'vue';
import { useLoop } from '@/Composables/useLoop';

const root = ref(null);
const { step } = useLoop(4, { interval: 1800, el: root });
const items = ['PAN card', 'Incorporation certificate', 'Signed engagement letter'];
</script>

<template>
    <div ref="root" class="mx-auto w-full max-w-[17rem] rounded-[2rem] border-[6px] border-ink bg-paper p-4 shadow-xl">
        <p class="eyebrow text-gray-400">Northwind Advisory</p>
        <p class="mt-1 font-display text-2xl leading-tight text-fg">Hi Sneha, three things please.</p>
        <div class="mt-3 h-1.5 rounded-full bg-gray-200">
            <div class="h-full rounded-full bg-accent transition-all duration-700" :style="{ width: `${(step / 3) * 100}%` }" />
        </div>
        <ul class="mt-4 space-y-2">
            <li v-for="(item, index) in items" :key="item" class="flex items-center justify-between rounded-xl bg-surface px-3 py-2.5 text-[13px] ring-1 ring-gray-200">
                <span class="truncate text-gray-700">{{ item }}</span>
                <span
                    class="ml-2 flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[11px] transition-all duration-500"
                    :class="index < step ? 'scale-100 bg-emerald-500 text-white' : 'scale-90 border border-dashed border-gray-300 text-transparent'"
                ><Icon name="check" class="h-3 w-3" :stroke-width="2.5" /></span>
            </li>
        </ul>
        <p class="mt-4 text-center font-mono text-[10px] uppercase tracking-wider text-gray-400">No login · works on any phone</p>
    </div>
</template>
