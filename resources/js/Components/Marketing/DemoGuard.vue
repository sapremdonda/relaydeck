<script setup>
import { ref } from 'vue';
import { useLoop } from '@/Composables/useLoop';

const root = ref(null);
// 0: card waits · 1: drag blocked · 2: last file arrives · 3: card moves in
const { step } = useLoop(4, { interval: 1700, el: root });
</script>

<template>
    <div ref="root" class="mx-auto grid w-full max-w-md grid-cols-2 gap-3">
        <div class="glass-faint rounded-2xl p-3">
            <p class="font-mono text-[10px] uppercase tracking-wider text-gray-500">Docs pending</p>
            <div
                v-if="step < 3"
                class="mt-3 rounded-xl border bg-surface p-3 transition-all duration-300"
                :class="[step === 1 ? 'translate-x-3 rotate-2 border-rose-300' : 'border-gray-200', step === 2 ? 'border-emerald-300' : '']"
            >
                <p class="text-sm font-semibold text-fg">Fatima Sheikh</p>
                <p class="mt-1 text-xs" :class="step === 2 ? 'text-emerald-600' : 'text-gray-500'">{{ step === 2 ? '3 of 3 uploaded' : '2 of 3 uploaded' }}</p>
            </div>
        </div>
        <div class="glass-faint relative rounded-2xl p-3">
            <p class="flex items-center gap-1.5 font-mono text-[10px] uppercase tracking-wider text-gray-500"><Icon name="lock" class="h-3.5 w-3.5" /> Under review</p>
            <Transition enter-active-class="transition duration-500 ease-out" enter-from-class="-translate-x-6 opacity-0">
                <div v-if="step === 3" class="mt-3 rounded-xl border-2 border-accent bg-surface p-3">
                    <p class="text-sm font-semibold text-fg">Fatima Sheikh</p>
                    <p class="mt-1 text-xs text-gray-500">Moved by itself</p>
                </div>
            </Transition>
            <Transition enter-active-class="transition duration-200" enter-from-class="scale-95 opacity-0" leave-active-class="transition duration-200" leave-to-class="opacity-0">
                <p v-if="step === 1" class="absolute inset-x-3 top-12 rounded-lg bg-rose-600 px-2.5 py-2 text-[11px] font-medium text-white shadow-lg">
                    Blocked: “Bank statement” is still missing
                </p>
            </Transition>
        </div>
    </div>
</template>
