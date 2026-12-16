<script setup>
import { computed, ref, watch } from 'vue';
import { useLoop } from '@/Composables/useLoop';

const root = ref(null);
const { step } = useLoop(5, { interval: 2600, el: root });

const STAGES = [
    { key: 'invited', label: 'Invited', dot: 'bg-gray-400' },
    { key: 'docs', label: 'Docs pending', dot: 'bg-amber-400' },
    { key: 'review', label: 'Under review', dot: 'bg-sky-500' },
    { key: 'approved', label: 'Approved', dot: 'bg-emerald-500' },
    { key: 'live', label: 'Live', dot: 'bg-accent' },
];

const FRAMES = [
    { pct: 0, bar: 'bg-gray-300', line: 'Portal link sent', toast: 'Link e-mailed to Sneha', icon: 'mail' },
    { pct: 66, bar: 'bg-amber-400', line: '2 of 3 documents in', toast: 'passport.pdf uploaded', icon: 'upload' },
    { pct: 100, bar: 'bg-sky-500', line: 'Moved here by itself', toast: 'Last file in. Sent to review', icon: 'bolt' },
    { pct: 100, bar: 'bg-emerald-500', line: '3 of 3 approved', toast: 'Approved by Priya', icon: 'check' },
    { pct: 100, bar: 'bg-accent', line: 'Handed to delivery', toast: 'Sneha is live', icon: 'flag' },
];

const OTHERS = [
    { name: 'Aarav Mehta', firm: 'Mehta Textiles', pct: 0 },
    { name: 'Rohan Gupta', firm: 'Pixelcraft Studio', pct: 33 },
    { name: 'Fatima Sheikh', firm: 'Crescent Foods', pct: 100 },
    { name: 'Karan Singh', firm: 'Singh Logistics', pct: 100 },
    { name: 'Meera Nair', firm: 'Nair & Co', pct: 100 },
];

const frame = computed(() => FRAMES[step.value]);

// Jumping from Live back to Invited fades instead of sliding backwards.
const instant = ref(false);
watch(step, (next, prev) => {
    instant.value = next < prev;
    if (instant.value) requestAnimationFrame(() => requestAnimationFrame(() => (instant.value = false)));
});
</script>

<template>
    <div ref="root" class="relative">
        <!-- Desktop / tablet: horizontal board -->
        <div class="glass relative hidden overflow-hidden rounded-3xl md:block">
            <div class="flex items-center justify-between border-b border-gray-100 px-5 py-3">
                <span class="eyebrow text-gray-400">Northwind Advisory / Onboarding</span>
                <span class="flex items-center gap-2 font-mono text-[11px] text-gray-500">
                    <span class="relative flex h-2 w-2"><span class="absolute h-full w-full animate-ping rounded-full bg-emerald-400 opacity-60" /><span class="h-2 w-2 rounded-full bg-emerald-500" /></span>
                    live
                </span>
            </div>

            <div class="relative grid grid-cols-5 gap-3 p-4">
                <div v-for="(stage, index) in STAGES" :key="stage.key" class="min-h-[15rem] rounded-xl bg-gray-100/60 p-2.5" :class="index === step ? 'bg-indigo-50/70' : ''" style="transition: background-color 0.5s">
                    <div class="flex items-center gap-1.5 px-1 pb-2.5">
                        <span class="h-1.5 w-1.5 rounded-full" :class="stage.dot" />
                        <span class="font-mono text-[10px] uppercase tracking-wider text-gray-500">{{ stage.label }}</span>
                    </div>
                    <div class="rounded-lg border border-gray-200/70 bg-surface/80 p-2.5 opacity-80">
                        <p class="truncate text-[12px] font-semibold text-fg">{{ OTHERS[index].name }}</p>
                        <p class="truncate text-[10px] text-gray-400">{{ OTHERS[index].firm }}</p>
                        <div class="mt-2 h-1 rounded-full bg-gray-100"><div class="h-full rounded-full bg-gray-300" :style="{ width: `${OTHERS[index].pct || 6}%` }" /></div>
                    </div>
                </div>

                <!-- The relayed card -->
                <div
                    class="absolute top-[7.9rem]"
                    :class="instant ? 'opacity-0' : 'opacity-100 transition-[left,opacity] duration-[900ms] ease-[cubic-bezier(0.65,0,0.35,1)]'"
                    :style="{ left: `calc(1rem + ${step} * ((100% - 2rem - 3rem) / 5 + 0.75rem) + 0.625rem)`, width: 'calc((100% - 2rem - 3rem) / 5 - 1.25rem)' }"
                >
                    <div :key="step" class="rounded-lg border-2 border-accent bg-surface p-2.5 shadow-[0_14px_30px_-12px_rgb(238_90_42/0.55)] animate-settle">
                        <p class="truncate text-[12px] font-semibold text-fg">Sneha Iyer</p>
                        <p class="truncate text-[10px] text-gray-400">Iyer &amp; Sons</p>
                        <div class="mt-2 h-1 rounded-full bg-gray-100">
                            <div class="h-full rounded-full transition-all duration-700" :class="frame.bar" :style="{ width: `${frame.pct || 6}%` }" />
                        </div>
                        <p class="mt-1.5 truncate font-mono text-[9px] uppercase tracking-wide text-gray-500">{{ frame.line }}</p>
                    </div>
                </div>
            </div>

            <!-- Notification -->
            <div class="pointer-events-none absolute bottom-4 right-4">
                <Transition
                    mode="out-in"
                    enter-active-class="transition duration-300 ease-out"
                    enter-from-class="translate-y-3 opacity-0"
                    leave-active-class="transition duration-200 ease-in"
                    leave-to-class="-translate-y-2 opacity-0"
                >
                    <div :key="step" class="flex items-center gap-2.5 rounded-xl bg-ink px-3.5 py-2.5 text-[13px] text-white shadow-lg">
                        <span class="flex h-6 w-6 items-center justify-center rounded-md bg-accent"><Icon :name="frame.icon" class="h-3.5 w-3.5" :stroke-width="2" /></span>
                        {{ frame.toast }}
                    </div>
                </Transition>
            </div>
        </div>

        <!-- Phone: vertical relay -->
        <ol class="space-y-2 md:hidden">
            <li
                v-for="(stage, index) in STAGES"
                :key="stage.key"
                class="rounded-xl border bg-surface px-4 py-3 transition-all duration-500"
                :class="index === step ? 'border-accent shadow-[0_14px_30px_-16px_rgb(238_90_42/0.6)]' : 'border-gray-200 opacity-60'"
            >
                <div class="flex items-center justify-between">
                    <span class="flex items-center gap-2">
                        <span class="h-2 w-2 rounded-full" :class="stage.dot" />
                        <span class="font-mono text-[11px] uppercase tracking-wider text-gray-600">{{ stage.label }}</span>
                    </span>
                    <Icon v-if="index < step" name="check" class="h-4 w-4 text-emerald-600" />
                </div>
                <Transition enter-active-class="transition duration-300" enter-from-class="opacity-0 -translate-y-1">
                    <div v-if="index === step" class="mt-2.5">
                        <p class="text-sm font-semibold text-fg">Sneha Iyer · <span class="font-normal text-gray-500">Iyer &amp; Sons</span></p>
                        <div class="mt-2 h-1.5 rounded-full bg-gray-100"><div class="h-full rounded-full transition-all duration-700" :class="frame.bar" :style="{ width: `${frame.pct || 6}%` }" /></div>
                        <p class="mt-2 flex items-center gap-1.5 text-xs text-gray-500"><Icon :name="frame.icon" class="h-3.5 w-3.5 text-accent" /> {{ frame.toast }}</p>
                    </div>
                </Transition>
            </li>
        </ol>
    </div>
</template>
