<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import MarketingLayout from '@/Layouts/MarketingLayout.vue';

defineProps({
    plan: { type: Object, required: true },
});

const page = usePage();

const included = [
    'Unlimited clients and document requests',
    'Unlimited teammates',
    'Passwordless client portal for any phone',
    'Automatic stage moves and owner alerts',
    'Automatic 48-hour reminders',
    'Approve or reject with notes',
    'Portal preview and team uploads',
    'Activity history on every card',
    'Private file storage and previews',
    'E-mail support from a real person',
];

const faqs = [
    { q: 'Do I need a card to start the trial?', a: 'No. Sign up and use everything during the trial. You only add a payment method if you decide to subscribe.' },
    { q: 'If I subscribe during the trial, when am I charged?', a: 'On the day your trial would have ended. Razorpay sets up the mandate straight away and takes the first payment then.' },
    { q: 'Which payment methods work?', a: 'UPI AutoPay, debit and credit cards, and net banking e-mandates, all through Razorpay.' },
    { q: 'Can I cancel?', a: 'Any time, from the Billing page. You keep access until the end of the month you have paid for and are not charged again.' },
    { q: 'What if I stop paying?', a: 'Nothing is deleted. Your board turns read-only and clients can still upload. Subscribe again to carry on where you left off.' },
    { q: 'Do you offer refunds?', a: 'Months that have started are not refunded, but mistaken or duplicate charges are refunded in full. The refund policy has the details.' },
];
</script>

<template>
    <Head title="Pricing" />

    <MarketingLayout>
        <section class="bg-paper-dots">
            <div class="mx-auto max-w-6xl px-5 pb-20 pt-16 sm:px-6 sm:pt-24">
                <p v-reveal class="eyebrow text-indigo-600">Pricing</p>
                <h1 v-reveal="80" class="display mt-5 max-w-4xl text-6xl sm:text-8xl">
                    One plan. <span class="italic text-indigo-600">No asterisks.</span>
                </h1>
                <p v-reveal="160" class="mt-7 max-w-xl text-lg leading-relaxed text-gray-600">
                    Try every feature free for {{ plan.trial_days }} days. After that, one flat monthly price covers your whole firm.
                </p>
            </div>
        </section>

        <section class="mx-auto -mt-6 max-w-6xl px-5 sm:px-6">
            <div class="grid gap-6 lg:grid-cols-5">
                <!-- The card -->
                <div v-reveal="{ variant: 'scale' }" class="relative lg:col-span-2">
                    <div class="glass-faint absolute inset-0 -rotate-3 rounded-3xl" aria-hidden="true" />
                    <div class="relative flex h-full flex-col rounded-3xl bg-ink p-8 text-white ring-1 ring-transparent dark:ring-white/10 shadow-[0_18px_36px_-20px_rgb(23_19_15/0.7)] sm:p-10">
                        <div class="flex items-center justify-between">
                            <p class="eyebrow text-[#A39887]">{{ plan.name }}</p>
                            <span class="rounded-full bg-indigo-600 px-2.5 py-1 font-mono text-[10px] uppercase tracking-wider">Everything</span>
                        </div>
                        <p class="mt-10 font-display text-8xl leading-none">{{ plan.price }}</p>
                        <p class="mt-3 text-[#A39887]">per workspace, per month</p>
                        <div class="mt-auto pt-10">
                            <Link as="button" v-if="!page.props.auth.user" :href="route('register')" class="btn-primary w-full !py-4 !text-base">Start {{ plan.trial_days }}-day free trial <Icon name="arrow-right" class="arrow h-4 w-4" /></Link>
                            <Link as="button" v-else :href="route('billing.show')" class="btn-primary w-full !py-4 !text-base">Go to billing <Icon name="arrow-right" class="arrow h-4 w-4" /></Link>
                            <p class="mt-4 text-center font-mono text-[11px] uppercase tracking-wider text-[#8C8172]">No card · cancel any time</p>
                        </div>
                    </div>
                </div>

                <!-- What's included -->
                <div v-reveal="120" class="card-surface p-8 sm:p-10 lg:col-span-3">
                    <h2 class="text-xl font-semibold text-fg">Everything is included</h2>
                    <ul class="mt-6 grid gap-x-8 gap-y-3.5 sm:grid-cols-2">
                        <li v-for="(item, index) in included" :key="item" v-reveal="160 + index * 40" class="flex gap-3 text-gray-700">
                            <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-indigo-50 text-indigo-600"><Icon name="check" class="h-3.5 w-3.5" :stroke-width="2.2" /></span>
                            {{ item }}
                        </li>
                    </ul>
                    <div class="mt-10 grid gap-4 border-t border-gray-100 pt-8 sm:grid-cols-3">
                        <div>
                            <p class="font-display text-4xl text-fg">∞</p>
                            <p class="mt-1 text-sm text-gray-500">clients &amp; teammates</p>
                        </div>
                        <div>
                            <p class="font-display text-4xl text-fg">{{ plan.trial_days }}</p>
                            <p class="mt-1 text-sm text-gray-500">days to try it</p>
                        </div>
                        <div>
                            <p class="font-display text-4xl text-fg">1</p>
                            <p class="mt-1 text-sm text-gray-500">price, all features</p>
                        </div>
                    </div>
                </div>
            </div>
            <p class="mt-6 text-center text-sm text-gray-500">
                Prices in {{ plan.currency }}, billed monthly through Razorpay. Taxes are added where applicable.
            </p>
        </section>

        <section class="mx-auto mt-32 max-w-6xl px-5 sm:px-6">
            <div class="grid gap-12 lg:grid-cols-3">
                <div v-reveal>
                    <h2 class="display text-5xl">Billing, <span class="italic text-indigo-600">plainly.</span></h2>
                    <p class="mt-4 text-gray-600">
                        Still unsure? <Link href="/contact" class="font-semibold text-fg underline decoration-indigo-300 underline-offset-4 hover:decoration-indigo-600">Ask us anything</Link>.
                    </p>
                </div>
                <div class="divide-y divide-gray-200 border-y border-gray-200 lg:col-span-2">
                    <details v-for="(faq, index) in faqs" :key="faq.q" v-reveal="index * 50" class="group py-5">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-6 text-lg font-medium text-fg">
                            {{ faq.q }}
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-gray-300 text-gray-500 transition duration-300 group-open:rotate-45 group-open:border-accent group-open:text-accent"><Icon name="plus" class="h-4 w-4" /></span>
                        </summary>
                        <p class="mt-3 max-w-2xl leading-relaxed text-gray-600">{{ faq.a }}</p>
                    </details>
                </div>
            </div>
        </section>
    </MarketingLayout>
</template>
