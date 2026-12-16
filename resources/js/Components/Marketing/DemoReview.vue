<script setup>
import { ref } from 'vue';
import { useLoop } from '@/Composables/useLoop';

const root = ref(null);
const { step } = useLoop(4, { interval: 1600, el: root });
</script>

<template>
    <div ref="root" class="mx-auto w-full max-w-sm">
        <div class="relative overflow-hidden rounded-2xl border border-gray-200 bg-white p-5">
            <div class="flex items-start gap-4">
                <div class="flex h-24 w-20 shrink-0 flex-col gap-1.5 rounded-lg bg-gray-100 p-2.5">
                    <span class="h-1.5 w-full rounded bg-gray-300" /><span class="h-1.5 w-4/5 rounded bg-gray-300" />
                    <span class="h-1.5 w-full rounded bg-gray-300" /><span class="h-1.5 w-3/5 rounded bg-gray-300" />
                    <span class="mt-auto h-4 w-8 rounded bg-indigo-200" />
                </div>
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-ink">Government ID</p>
                    <p class="font-mono text-[11px] text-gray-400">aadhaar-front.jpg · 1.2 MB</p>
                    <div class="mt-3 flex gap-2">
                        <span class="rounded-lg px-2.5 py-1 text-xs font-semibold transition" :class="step === 1 ? 'bg-emerald-600 text-white ring-4 ring-emerald-100' : 'bg-emerald-50 text-emerald-700'">Approve</span>
                        <span class="rounded-lg px-2.5 py-1 text-xs font-semibold transition" :class="step === 3 ? 'bg-rose-600 text-white ring-4 ring-rose-100' : 'bg-rose-50 text-rose-700'">Reject</span>
                    </div>
                </div>
            </div>
            <Transition enter-active-class="transition duration-300 ease-out" enter-from-class="scale-150 opacity-0" leave-active-class="transition duration-200" leave-to-class="opacity-0">
                <span v-if="step === 1 || step === 2" class="absolute right-4 top-4 -rotate-12 rounded-md border-2 border-emerald-600 px-2 py-0.5 font-mono text-xs font-bold uppercase tracking-widest text-emerald-600">Approved</span>
            </Transition>
            <Transition enter-active-class="transition duration-300 ease-out" enter-from-class="translate-y-2 opacity-0">
                <p v-if="step === 3" class="mt-4 rounded-lg bg-rose-50 px-3 py-2 text-xs text-rose-800">
                    “The photo is cut off at the bottom. Please upload the full card.” <span class="text-rose-500">· sent to client</span>
                </p>
            </Transition>
        </div>
    </div>
</template>
