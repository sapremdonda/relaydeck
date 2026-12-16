<script setup>
import { Head, Link } from '@inertiajs/vue3';
import MarketingLayout from '@/Layouts/MarketingLayout.vue';

const props = defineProps({
    plan: { type: Object, required: true },
});

const stages = [
    { label: 'Invited', dot: 'bg-gray-400', text: 'Add a client. They get a private upload link by e-mail. No account, no password.' },
    { label: 'Docs Pending', dot: 'bg-amber-400', text: 'They upload from any phone. A reminder goes out if they go quiet for 48 hours.' },
    { label: 'Under Review', dot: 'bg-sky-400', text: 'The last required file moves the card here by itself, and you get an e-mail.' },
    { label: 'Approved', dot: 'bg-emerald-400', text: 'Approve each file, or reject it with a note. The client is told exactly what to fix.' },
    { label: 'Live', dot: 'bg-indigo-300', text: 'Hand over to delivery, with a full history of who did what and when.' },
];

const features = [
    {
        title: 'A portal your clients will actually use.',
        text: 'One private link per client. They see a checklist, upload from their phone, and can see what was rejected and why. No sign-up, nothing to install.',
        icon: 'M10.5 1.5H8.25A2.25 2.25 0 0 0 6 3.75v16.5a2.25 2.25 0 0 0 2.25 2.25h7.5A2.25 2.25 0 0 0 18 20.25V3.75a2.25 2.25 0 0 0-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3',
        wide: true,
    },
    {
        title: 'Stages that guard themselves.',
        text: "A card can't reach Under Review or Approved until the checklist is really complete. Owners can override, and the reason is logged.",
        icon: 'M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z',
    },
    {
        title: 'Reminders on autopilot.',
        text: 'Clients stuck for 48 hours get a polite nudge listing exactly what is still missing. You never write a chaser again.',
        icon: 'M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0',
    },
    {
        title: 'Review in one drawer.',
        text: 'Preview PDFs and photos, approve or reject with a note, upload files clients sent by WhatsApp, and fix a mistyped e-mail without starting over.',
        icon: 'M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z',
    },
    {
        title: 'Your whole team, one board.',
        text: 'Invite colleagues with a link. Everyone sees the same live board, and the activity log shows who moved what.',
        icon: 'M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z',
    },
];

const promises = [
    { title: 'Made in India', text: 'Pay in rupees with UPI, cards or net banking. Built around how Indian CAs and agencies collect KYC and company papers.' },
    { title: 'No logins for clients', text: 'A private link is all they need. It works on any phone, and you can rotate it any time.' },
    { title: 'Your data stays yours', text: 'Files are stored privately and only ever streamed to your team and that client. Export or delete them whenever you like.' },
    { title: 'Open source', text: 'The full code is public under the AGPL. Prefer to run it yourself? You can.' },
];

const faqs = [
    { q: 'Do my clients need to create an account?', a: 'No. Each client gets a private link. They open it on any device, see the list of documents you asked for, and upload. That is all.' },
    { q: 'What happens when my free trial ends?', a: `You can keep viewing your board and your clients can keep uploading, but moving cards and reviewing files needs a subscription. Subscribe during the trial and you won't be charged until it ends.` },
    { q: 'How do I pay?', a: 'Through Razorpay, with UPI AutoPay, debit or credit card, or net banking. You are billed monthly and can cancel any time from the Billing page.' },
    { q: 'Is there a limit on clients or team members?', a: 'No. One plan, unlimited clients, unlimited teammates, every feature.' },
    { q: 'Which files can clients upload?', a: 'PDFs, photos (JPG, PNG, WEBP, HEIC), Word and Excel files, CSV and text, up to 20 MB each.' },
    { q: 'Can I see what my client sees?', a: 'Yes. Click "Preview portal" on any card to open their exact page. Your visit is not counted as theirs.' },
];

const preview = {
    invited: [{ name: 'Aarav Mehta', sub: 'Mehta Textiles', pct: 0 }],
    docs_pending: [
        { name: 'Sneha Iyer', sub: 'Iyer & Sons', pct: 66, stuck: true },
        { name: 'Rohan Gupta', sub: 'Pixelcraft Studio', pct: 33 },
    ],
    under_review: [{ name: 'Fatima Sheikh', sub: 'Crescent Foods', pct: 100, auto: true }],
    approved: [{ name: 'Karan Singh', sub: 'Singh Logistics', pct: 100 }],
};
</script>

<template>
    <Head title="Client onboarding that runs itself">
        <meta
            name="description"
            content="RelayDeck is a Kanban board for agencies, CAs and consultants. Clients upload documents through a private link, and the board moves forward on its own."
        />
    </Head>

    <MarketingLayout>
        <!-- Hero -->
        <section class="mx-auto max-w-6xl px-6 pb-10 pt-16 text-center sm:pt-24">
            <Link
                :href="route('register')"
                class="inline-flex items-center gap-2 rounded-full border border-gray-200 bg-white px-1.5 py-1 pr-4 text-sm text-gray-600 shadow-sm transition hover:border-gray-300"
            >
                <span class="rounded-full bg-indigo-100 px-2.5 py-0.5 text-xs font-semibold text-indigo-700">Free</span>
                {{ plan.trial_days }}-day trial, no card needed
            </Link>

            <h1 class="mx-auto mt-8 max-w-4xl text-5xl font-bold leading-[0.95] text-ink sm:text-7xl lg:text-[5.5rem]">
                Client onboarding that <span class="text-gradient">runs itself.</span>
            </h1>

            <p class="mx-auto mt-7 max-w-2xl text-lg leading-relaxed text-gray-500 sm:text-xl">
                RelayDeck is a Kanban board for agencies, CAs and consultants. Clients upload documents through a private link,
                and every card moves forward on its own.
            </p>

            <div class="mt-10 flex flex-wrap items-center justify-center gap-4">
                <Link :href="route('register')" class="btn-primary !px-7 !py-3.5 !text-base">Start your free trial</Link>
                <a href="#how-it-works" class="btn-outline !px-7 !py-3.5 !text-base">See how it works</a>
            </div>
            <p class="mt-4 text-sm text-gray-400">Then {{ plan.price }}/month for your whole team. Cancel any time.</p>
        </section>

        <!-- Product preview -->
        <section class="mx-auto max-w-6xl px-4 sm:px-6" aria-label="Preview of the RelayDeck board">
            <div class="relative rounded-[2rem] border border-gray-200 bg-white/70 p-3 shadow-[0_30px_80px_-20px_rgb(6_34_45/0.25)] backdrop-blur sm:p-5">
                <div class="grid gap-3 overflow-hidden sm:grid-cols-2 lg:grid-cols-4">
                    <div v-for="(cards, key) in preview" :key="key" class="rounded-2xl bg-gray-50 p-3 text-left">
                        <div class="flex items-center gap-2 px-1 pb-3">
                            <span
                                class="h-2 w-2 rounded-full"
                                :class="{ invited: 'bg-gray-400', docs_pending: 'bg-amber-400', under_review: 'bg-sky-500', approved: 'bg-emerald-500' }[key]"
                            />
                            <span class="text-sm font-semibold text-ink">{{ { invited: 'Invited', docs_pending: 'Docs Pending', under_review: 'Under Review', approved: 'Approved' }[key] }}</span>
                            <span class="rounded-full bg-white px-1.5 text-[11px] text-gray-500 ring-1 ring-gray-200">{{ cards.length }}</span>
                        </div>
                        <div class="space-y-2">
                            <div v-for="card in cards" :key="card.name" class="rounded-xl border border-gray-200 bg-white p-3 shadow-sm">
                                <p class="text-sm font-semibold text-ink">{{ card.name }}</p>
                                <p class="text-xs text-gray-500">{{ card.sub }}</p>
                                <div class="mt-2.5 h-1.5 rounded-full bg-gray-100">
                                    <div class="h-full rounded-full" :class="card.pct === 100 ? 'bg-emerald-500' : 'bg-indigo-500'" :style="{ width: `${card.pct || 4}%` }" />
                                </div>
                                <p v-if="card.stuck" class="mt-2 text-[11px] font-medium text-amber-700">Reminder sent this morning</p>
                                <p v-if="card.auto" class="mt-2 text-[11px] font-medium text-sky-700">Moved here automatically</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Floating callouts -->
                <div class="absolute -bottom-6 -left-4 hidden rounded-2xl border border-gray-200 bg-white px-4 py-3 text-left shadow-lg lg:block">
                    <p class="eyebrow text-[10px] text-gray-400">Client portal</p>
                    <p class="font-display text-lg font-semibold text-ink">No login needed</p>
                </div>
                <div class="absolute -bottom-6 -right-4 hidden rounded-2xl border border-gray-200 bg-white px-4 py-3 text-left shadow-lg lg:block">
                    <p class="eyebrow text-[10px] text-gray-400">Waiting on clients</p>
                    <p class="font-display text-lg font-semibold text-gold">0 chasers sent by you</p>
                </div>
            </div>
        </section>

        <!-- How it works (dark panel) -->
        <section id="how-it-works" class="mx-3 mt-24 scroll-mt-28 overflow-hidden rounded-[2rem] bg-gradient-to-b from-[#0A3442] to-ink px-6 py-20 text-white sm:mx-6">
            <div class="mx-auto max-w-6xl">
                <p class="eyebrow text-[#D6A735]">How it works</p>
                <div class="mt-3 grid items-end gap-6 lg:grid-cols-2">
                    <h2 class="text-4xl font-bold leading-tight text-white sm:text-5xl">Five stages.<br />Zero chasing.</h2>
                    <p class="text-lg leading-relaxed text-white/70">
                        Every client moves through the same strict path. RelayDeck sends the links, waits for the files, nudges latecomers and calls
                        you in only when there is something to review.
                    </p>
                </div>

                <ol class="mt-14 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                    <li v-for="(stage, index) in stages" :key="stage.label" class="rounded-2xl border border-white/10 bg-white/[0.04] p-5">
                        <div class="flex items-center gap-2">
                            <span class="font-display text-sm font-semibold text-white/40">0{{ index + 1 }}</span>
                            <span class="h-2 w-2 rounded-full" :class="stage.dot" />
                        </div>
                        <h3 class="mt-3 text-lg font-semibold text-white">{{ stage.label }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-white/60">{{ stage.text }}</p>
                    </li>
                </ol>
            </div>
        </section>

        <!-- Features -->
        <section id="features" class="mx-auto mt-28 max-w-6xl scroll-mt-28 px-6">
            <div class="grid items-end gap-6 lg:grid-cols-2">
                <h2 class="text-4xl font-bold leading-tight text-ink sm:text-5xl">Everything between "welcome aboard" and "we're live".</h2>
                <p class="text-lg leading-relaxed text-gray-500">
                    Built for firms that collect PAN cards, incorporation certificates, signed agreements and brand assets every single week.
                </p>
            </div>

            <div class="mt-14 grid gap-5 md:grid-cols-3">
                <article
                    v-for="feature in features"
                    :key="feature.title"
                    class="rounded-3xl border border-gray-200 bg-white p-7 transition hover:shadow-[0_20px_50px_-20px_rgb(6_34_45/0.25)]"
                    :class="feature.wide ? 'bg-gradient-to-br from-indigo-50 to-white md:col-span-2' : ''"
                >
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" :d="feature.icon" />
                        </svg>
                    </div>
                    <h3 class="mt-6 text-xl font-semibold text-ink">{{ feature.title }}</h3>
                    <p class="mt-2 leading-relaxed text-gray-500">{{ feature.text }}</p>
                </article>
            </div>
        </section>

        <!-- Promises -->
        <section class="mx-auto mt-28 max-w-6xl px-6">
            <div class="grid gap-10 sm:grid-cols-2 lg:grid-cols-4">
                <div v-for="(item, index) in promises" :key="item.title" class="border-t-2 border-ink pt-5">
                    <p class="font-display text-sm font-semibold text-gold">0{{ index + 1 }}</p>
                    <h3 class="mt-3 text-xl font-semibold text-ink">{{ item.title }}</h3>
                    <p class="mt-2 leading-relaxed text-gray-500">{{ item.text }}</p>
                </div>
            </div>
        </section>

        <!-- Pricing teaser -->
        <section class="mx-auto mt-28 max-w-6xl px-6">
            <div class="grid items-center gap-10 rounded-[2rem] border border-gray-200 bg-white p-8 sm:p-12 lg:grid-cols-2">
                <div>
                    <p class="eyebrow text-gold">Pricing</p>
                    <h2 class="mt-3 text-4xl font-bold leading-tight text-ink sm:text-5xl">One plan.<br />Everything included.</h2>
                    <p class="mt-4 text-lg text-gray-500">Unlimited clients, unlimited teammates, every feature. No per-seat maths.</p>
                </div>
                <div class="rounded-3xl bg-gray-50 p-8 text-center">
                    <p class="font-display text-6xl font-bold text-ink">{{ plan.price }}</p>
                    <p class="mt-1 text-gray-500">per workspace, per month</p>
                    <Link :href="route('register')" class="btn-primary mt-6 w-full !py-3.5">Start {{ plan.trial_days }}-day free trial</Link>
                    <Link href="/pricing" class="mt-3 inline-block text-sm font-medium text-indigo-600 hover:text-indigo-500">See what's included →</Link>
                </div>
            </div>
        </section>

        <!-- FAQ -->
        <section id="faq" class="mx-auto mt-28 max-w-3xl scroll-mt-28 px-6">
            <h2 class="text-center text-4xl font-bold text-ink sm:text-5xl">Questions, answered.</h2>
            <div class="mt-12 divide-y divide-gray-200 rounded-3xl border border-gray-200 bg-white">
                <details v-for="faq in faqs" :key="faq.q" class="group px-6 py-5">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-semibold text-ink">
                        {{ faq.q }}
                        <span class="text-xl text-gray-400 transition group-open:rotate-45">+</span>
                    </summary>
                    <p class="mt-3 leading-relaxed text-gray-500">{{ faq.a }}</p>
                </details>
            </div>
        </section>

        <!-- Final CTA -->
        <section class="mx-auto mt-28 max-w-4xl px-6 text-center">
            <h2 class="text-5xl font-bold leading-[1.02] text-ink sm:text-7xl">Stop chasing.<br /><span class="text-gradient">Start onboarding.</span></h2>
            <p class="mt-6 text-lg text-gray-500">Set up your first client in under two minutes.</p>
            <div class="mt-10 flex flex-wrap justify-center gap-4">
                <Link :href="route('register')" class="btn-primary !px-7 !py-3.5 !text-base">Start your free trial</Link>
                <Link href="/contact" class="btn-outline !px-7 !py-3.5 !text-base">Talk to us</Link>
            </div>
        </section>
    </MarketingLayout>
</template>
