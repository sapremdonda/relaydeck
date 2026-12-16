<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import MarketingLayout from '@/Layouts/MarketingLayout.vue';
import CtaBand from '@/Components/Marketing/CtaBand.vue';
import DemoGuard from '@/Components/Marketing/DemoGuard.vue';
import DemoPortal from '@/Components/Marketing/DemoPortal.vue';
import DemoReminder from '@/Components/Marketing/DemoReminder.vue';
import Marquee from '@/Components/Marketing/Marquee.vue';
import RelayHero from '@/Components/Marketing/RelayHero.vue';

defineProps({
    plan: { type: Object, required: true },
});

const page = usePage();

const documents = [
    'PAN card', 'GST certificate', 'Certificate of incorporation', 'Signed engagement letter', 'Board resolution',
    'Bank statement', 'Cancelled cheque', 'Aadhaar', 'Passport', 'MSME certificate', 'Brand guidelines', 'Logo files',
    'Partnership deed', 'Address proof', 'Last year’s ITR',
];

const highlights = [
    {
        n: '01',
        title: 'Clients upload without an account.',
        text: 'One private link per client. A checklist, an upload button, and a clear note when something needs redoing.',
        demo: DemoPortal,
    },
    {
        n: '02',
        title: 'Nobody chases anybody.',
        text: 'Quiet for 48 hours? RelayDeck sends a polite reminder listing exactly what is missing.',
        demo: DemoReminder,
    },
    {
        n: '03',
        title: 'The board keeps itself honest.',
        text: "A card can't reach review until the checklist is really complete, and moves there by itself when it is.",
        demo: DemoGuard,
    },
];
</script>

<template>
    <Head title="Client onboarding that passes itself along">
        <meta
            name="description"
            content="RelayDeck is an onboarding board for agencies, CAs and consultants. Clients upload documents through a private link, and every card moves forward on its own."
        />
    </Head>

    <MarketingLayout>
        <!-- Hero -->
        <section class="bg-paper-dots">
            <div class="mx-auto max-w-6xl px-5 pb-16 pt-14 sm:px-6 sm:pt-20">
                <div class="grid items-end gap-8 lg:grid-cols-12">
                    <div class="lg:col-span-8">
                        <p v-reveal class="eyebrow inline-flex items-center gap-2 glass rounded-full px-3 py-1.5 text-gray-500">
                            <span class="h-1.5 w-1.5 rounded-full bg-accent" />
                            For agencies, CAs &amp; consultants
                        </p>
                        <h1 v-reveal="80" class="display mt-6 text-[3.4rem] sm:text-[5.5rem] lg:text-[6.6rem]">
                            Clients send the documents.
                            <span class="italic text-indigo-600">The board does the rest.</span>
                        </h1>
                    </div>
                    <div v-reveal="180" class="lg:col-span-4 lg:pb-3">
                        <p class="text-lg leading-relaxed text-gray-600">
                            RelayDeck turns client onboarding into a relay: links go out, files come in, reminders send themselves, and every
                            card moves to the next stage the moment it's ready.
                        </p>
                        <div class="mt-7 flex flex-wrap gap-3">
                            <Link as="button" v-if="!page.props.auth.user" :href="route('register')" class="btn-primary !px-6 !py-3.5">Start free trial <Icon name="arrow-right" class="arrow h-4 w-4" /></Link>
                            <Link as="button" v-else :href="route('board.index')" class="btn-primary !px-6 !py-3.5">Open your board <Icon name="arrow-right" class="arrow h-4 w-4" /></Link>
                            <Link as="button" href="/how-it-works" class="btn-outline !px-6 !py-3.5">How it works</Link>
                        </div>
                        <p class="mt-4 font-mono text-[11px] uppercase tracking-wider text-gray-400">
                            {{ plan.trial_days }} days free · no card · then {{ plan.price }}/mo
                        </p>
                    </div>
                </div>

                <div v-reveal="{ delay: 260, variant: 'scale' }" class="mt-14">
                    <RelayHero />
                </div>
            </div>
        </section>

        <!-- Ticker -->
        <section class="glass !rounded-none py-6" aria-label="Documents RelayDeck collects">
            <p class="eyebrow mb-4 text-center text-gray-400">Collect anything your onboarding needs</p>
            <Marquee :items="documents" />
        </section>

        <!-- Highlights -->
        <section class="mx-auto mt-28 max-w-6xl px-5 sm:px-6">
            <div class="flex flex-wrap items-end justify-between gap-6">
                <h2 v-reveal class="display max-w-2xl text-5xl sm:text-6xl">
                    Built for the busiest week of every engagement: <span class="italic text-indigo-600">the first one.</span>
                </h2>
                <Link v-reveal="100" href="/features" class="group text-sm font-semibold text-fg">
                    <span class="link-underline">Explore every feature</span> <Icon name="arrow-right" class="arrow h-4 w-4" />
                </Link>
            </div>

            <div class="mt-14 grid gap-5 lg:grid-cols-3">
                <article
                    v-for="(item, index) in highlights"
                    :key="item.n"
                    v-reveal="index * 110"
                    class="card-surface flex flex-col overflow-hidden transition duration-300 hover:border-indigo-300/60 hover:shadow-[0_16px_32px_-18px_rgb(23_19_15/0.35)]"
                >
                    <div class="flex min-h-[19rem] items-center justify-center border-b border-gray-200/50 p-6">
                        <component :is="item.demo" />
                    </div>
                    <div class="flex-1 p-7">
                        <p class="font-mono text-xs text-indigo-600">{{ item.n }}</p>
                        <h3 class="mt-2 text-xl font-semibold tracking-tight text-fg">{{ item.title }}</h3>
                        <p class="mt-2 leading-relaxed text-gray-500">{{ item.text }}</p>
                    </div>
                </article>
            </div>
        </section>

        <!-- Five stages -->
        <section class="mx-auto mt-28 max-w-6xl px-5 sm:px-6">
            <div class="grid gap-12 rounded-3xl bg-ink p-8 text-white ring-1 ring-transparent sm:p-14 lg:grid-cols-2 dark:ring-white/10">
                <div v-reveal>
                    <p class="eyebrow text-indigo-300">The relay</p>
                    <h2 class="mt-4 font-display text-5xl leading-[0.95] sm:text-6xl">Five stages.<br /><span class="italic text-indigo-400">One direction.</span></h2>
                    <p class="mt-6 max-w-md leading-relaxed text-[#A39887]">
                        Every client follows the same strict path, so nothing is skipped and nobody wonders who has the baton.
                    </p>
                    <Link as="button" href="/how-it-works" class="btn mt-8 border border-white/20 text-white hover:border-indigo-400 hover:bg-white/10">
                        Walk through it <Icon name="arrow-right" class="arrow h-4 w-4" />
                    </Link>
                </div>
                <ol class="space-y-2">
                    <li
                        v-for="(stage, index) in ['Invited', 'Docs pending', 'Under review', 'Approved', 'Live']"
                        :key="stage"
                        v-reveal="{ delay: index * 90, variant: 'left' }"
                        class="group flex items-center justify-between rounded-2xl border border-white/10 px-5 py-4 transition hover:border-indigo-400/60 hover:bg-white/[0.03]"
                    >
                        <span class="flex items-center gap-4">
                            <span class="font-mono text-xs text-[#8C8172]">0{{ index + 1 }}</span>
                            <span class="font-display text-3xl">{{ stage }}</span>
                        </span>
                        <Icon name="arrow-right" class="h-5 w-5 text-[#6F6557] transition group-hover:translate-x-1 group-hover:text-indigo-400" />
                    </li>
                </ol>
            </div>
        </section>

        <!-- Pricing teaser -->
        <section class="mx-auto mt-28 max-w-6xl px-5 sm:px-6">
            <div class="grid items-center gap-14 lg:grid-cols-2">
                <div v-reveal>
                    <p class="eyebrow text-indigo-600">Pricing</p>
                    <h2 class="display mt-4 text-5xl sm:text-6xl">One price. <span class="italic">Whole team.</span></h2>
                    <p class="mt-5 max-w-md text-lg leading-relaxed text-gray-600">
                        Unlimited clients and teammates for {{ plan.price }} a month. No per-seat maths, no feature tiers.
                    </p>
                    <Link href="/pricing" class="group mt-6 inline-flex text-sm font-semibold text-fg">
                        <span class="link-underline">See pricing</span>&nbsp;<Icon name="arrow-right" class="arrow h-4 w-4" />
                    </Link>
                </div>

                <!-- Price as a fanned "deck" -->
                <div v-reveal="{ delay: 120, variant: 'scale' }" class="relative mx-auto h-72 w-full max-w-sm">
                    <div class="glass-faint absolute inset-0 rotate-[-8deg] rounded-3xl" />
                    <div class="glass absolute inset-0 rotate-[-3deg] rounded-3xl" />
                    <div class="absolute inset-0 flex flex-col justify-between rounded-3xl bg-indigo-600 p-8 text-white shadow-[0_16px_32px_-18px_rgb(201_70_26/0.8)] transition duration-500 hover:rotate-2">
                        <p class="eyebrow text-white/70">{{ plan.name }}</p>
                        <div>
                            <p class="font-display text-7xl leading-none">{{ plan.price }}</p>
                            <p class="mt-2 text-white/80">per workspace / month</p>
                        </div>
                        <p class="font-mono text-[11px] uppercase tracking-wider text-white/70">{{ plan.trial_days }}-day free trial</p>
                    </div>
                </div>
            </div>
        </section>

        <CtaBand />
    </MarketingLayout>
</template>
