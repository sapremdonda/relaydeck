<script setup>
import { ref } from 'vue';
import { useLoop } from '@/Composables/useLoop';

const root = ref(null);
const { step } = useLoop(2, { interval: 2600, el: root });
</script>

<template>
    <div ref="root" class="mx-auto w-full max-w-sm space-y-3">
        <div class="flex items-center gap-3 glass rounded-2xl p-4">
            <span class="font-mono text-xs text-gray-400">48:00:00</span>
            <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-gray-100">
                <div class="h-full rounded-full bg-amber-400 transition-all ease-linear" :class="step === 0 ? 'w-full duration-[2500ms]' : 'w-0 duration-0'" />
            </div>
            <span class="font-mono text-xs text-gray-400">quiet</span>
        </div>
        <Transition mode="out-in" enter-active-class="transition duration-500 ease-out" enter-from-class="translate-y-3 opacity-0" leave-active-class="transition duration-200" leave-to-class="opacity-0">
            <div v-if="step === 1" class="glass rounded-2xl p-5 shadow-[0_20px_40px_-24px_rgb(23_19_15/0.45)]">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-full bg-indigo-50 text-indigo-600"><Icon name="bell" class="h-5 w-5 origin-top animate-wiggle" /></span>
                    <div>
                        <p class="text-sm font-semibold text-fg">Reminder: 2 documents still needed</p>
                        <p class="text-xs text-gray-500">To Rohan Gupta · from Northwind Advisory</p>
                    </div>
                </div>
                <ul class="mt-4 space-y-1.5 text-sm text-gray-600">
                    <li>· GST registration certificate</li>
                    <li>· Cancelled cheque</li>
                </ul>
                <span class="mt-4 inline-flex rounded-lg bg-ink px-3 py-1.5 text-xs font-semibold text-white">Upload documents</span>
            </div>
            <div v-else class="flex h-[12.5rem] items-center justify-center rounded-2xl border border-dashed border-gray-300 text-sm text-gray-400">
                Waiting on Rohan…
            </div>
        </Transition>
    </div>
</template>
