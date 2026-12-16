<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import MarketingLayout from '@/Layouts/MarketingLayout.vue';
import CtaBand from '@/Components/Marketing/CtaBand.vue';

const steps = [
    {
        stage: 'Invited',
        dot: 'bg-gray-400',
        title: 'You add a client.',
        text: 'Type their name and e-mail and tick the documents you need. Start from your default checklist or write your own.',
        auto: ['Creates a private portal link', 'E-mails it from your firm’s name', 'Starts the activity log'],
        who: 'You',
    },
    {
        stage: 'Docs pending',
        dot: 'bg-amber-400',
        title: 'They open the link and upload.',
        text: 'No account, no password. They see the checklist on their phone and upload each file. Opening the link moves the card here.',
        auto: ['Moves the card when the link is opened', 'Reminds them after 48 quiet hours', 'Keeps every version of re-uploaded files'],
        who: 'Your client',
    },
    {
        stage: 'Under review',
        dot: 'bg-sky-500',
        title: 'The last file lands.',
        text: 'The moment every required document is in, the card moves to review by itself and the workspace owner gets an e-mail.',
        auto: ['Moves the card automatically', 'Notifies the owner', 'Blocks manual moves until the checklist is complete'],
        who: 'RelayDeck',
    },
    {
        stage: 'Approved',
        dot: 'bg-emerald-500',
        title: 'You check each file.',
        text: 'Preview and approve each document, or reject it with a note. A rejected required file sends the card back and tells the client what to fix.',
        auto: ['E-mails the client your rejection note', 'Sends the card back, then forward again on re-upload', 'Only allows Approved when every required file is'],
        who: 'You',
    },
    {
        stage: 'Live',
        dot: 'bg-accent',
        title: 'Hand over to delivery.',
        text: 'Move the card to Live. Onboarding is done, the portal is closed, and the full history stays on the card.',
        auto: ['Locks the checklist', 'Closes the portal for uploads', 'Keeps the complete audit trail'],
        who: 'You',
    },
];

// Fill the vertical progress line as the timeline scrolls past.
const timeline = ref(null);
const progress = ref(0);
const active = ref(0);
const stepEls = ref([]);

function onScroll() {
    const el = timeline.value;
    if (!el) return;

    const rect = el.getBoundingClientRect();
    const middle = window.innerHeight * 0.55;
    const next = Math.round(Math.min(1, Math.max(0, (middle - rect.top) / rect.height)) * 500) / 500;
    if (next !== progress.value) progress.value = next;

    let current = 0;
    stepEls.value.forEach((step, index) => {
        if (step && step.getBoundingClientRect().top < middle) current = index;
    });
    if (current !== active.value) active.value = current;
}

// Run the layout reads at most once per frame.
let ticking = false;
const scheduleScroll = () => {
    if (ticking) return;
    ticking = true;
    requestAnimationFrame(() => {
        ticking = false;
        onScroll();
    });
};

onMounted(() => {
    onScroll();
    window.addEventListener('scroll', scheduleScroll, { passive: true });
    window.addEventListener('resize', scheduleScroll, { passive: true });
});
onBeforeUnmount(() => {
    window.removeEventListener('scroll', scheduleScroll);
    window.removeEventListener('resize', scheduleScroll);
});

const roles = [
    { who: 'You', does: 'Add the client, choose the documents, review the files, and say when they are live.' },
    { who: 'Your client', does: 'Opens one link and uploads. That is the whole job, on any phone.' },
    { who: 'RelayDeck', does: 'Sends links and reminders, moves cards, notifies you, and writes everything down.' },
];
</script>

<template>
    <Head title="How it works" />

    <MarketingLayout>
        <section class="bg-paper-dots">
            <div class="mx-auto max-w-6xl px-5 pb-20 pt-16 sm:px-6 sm:pt-24">
                <p v-reveal class="eyebrow text-indigo-600">How it works</p>
                <h1 v-reveal="80" class="display mt-5 max-w-4xl text-6xl sm:text-8xl">
                    Five stages. <span class="italic text-indigo-600">One baton.</span>
                </h1>
                <p v-reveal="160" class="mt-7 max-w-xl text-lg leading-relaxed text-gray-600">
                    Every client runs the same relay. Here is who carries the baton at each leg, and what RelayDeck does on its own.
                </p>
            </div>
        </section>

        <!-- Timeline -->
        <section ref="timeline" class="relative mx-auto mt-16 max-w-5xl px-5 sm:px-6">
            <div class="absolute bottom-0 left-[2.15rem] top-0 w-px bg-gray-200 sm:left-[2.4rem]" aria-hidden="true">
                <div class="h-full w-full origin-top bg-accent will-change-transform" :style="{ transform: `scaleY(${progress})` }" />
            </div>

            <ol class="space-y-16">
                <li v-for="(step, index) in steps" :key="step.stage" :ref="(el) => (stepEls[index] = el)" class="relative grid gap-6 pl-14 sm:pl-20 lg:grid-cols-5">
                    <span
                        class="absolute left-[1.4rem] top-1 flex h-6 w-6 items-center justify-center rounded-full border-2 bg-paper transition-[transform,border-color] duration-500 sm:left-[1.65rem]"
                        :class="index <= active ? 'scale-110 border-accent' : 'border-gray-300'"
                    >
                        <span class="h-2 w-2 rounded-full transition-colors duration-500" :class="index <= active ? step.dot : 'bg-gray-300'" />
                    </span>

                    <div v-reveal class="lg:col-span-3">
                        <p class="font-mono text-xs uppercase tracking-wider text-gray-500">
                            Stage 0{{ index + 1 }} · <span class="text-fg">{{ step.stage }}</span> · baton: {{ step.who }}
                        </p>
                        <h2 class="display mt-3 text-4xl sm:text-5xl">{{ step.title }}</h2>
                        <p class="mt-4 text-lg leading-relaxed text-gray-600">{{ step.text }}</p>
                    </div>

                    <div v-reveal="120" class="lg:col-span-2">
                        <div class="glass rounded-2xl p-5 ring-1 transition-[--tw-ring-color] duration-500" :class="index === active ? 'ring-indigo-400/70' : 'ring-transparent'">
                            <p class="eyebrow text-gray-400">RelayDeck does</p>
                            <ul class="mt-3 space-y-2">
                                <li v-for="item in step.auto" :key="item" class="flex items-start gap-2.5 text-sm text-gray-700">
                                    <Icon name="bolt" class="mt-0.5 h-4 w-4 text-indigo-600" />{{ item }}
                                </li>
                            </ul>
                        </div>
                    </div>
                </li>
            </ol>
        </section>

        <!-- Roles -->
        <section class="mx-auto mt-32 max-w-6xl px-5 sm:px-6">
            <h2 v-reveal class="display text-5xl sm:text-6xl">Who does <span class="italic text-indigo-600">what.</span></h2>
            <div class="mt-12 grid gap-5 md:grid-cols-3">
                <div v-for="(role, index) in roles" :key="role.who" v-reveal="index * 100" class="rounded-2xl p-8" :class="role.who === 'RelayDeck' ? 'bg-ink text-white ring-1 ring-transparent dark:ring-white/10' : 'card-surface'">
                    <p class="font-display text-4xl" :class="role.who === 'RelayDeck' ? 'text-indigo-400' : 'text-fg'">{{ role.who }}</p>
                    <p class="mt-4 leading-relaxed" :class="role.who === 'RelayDeck' ? 'text-[#D5CBBC]' : 'text-gray-600'">{{ role.does }}</p>
                </div>
            </div>
        </section>

        <CtaBand title="Try the relay with one real client." />
    </MarketingLayout>
</template>
