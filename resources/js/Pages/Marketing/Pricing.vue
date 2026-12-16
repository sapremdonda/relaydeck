<script setup>
import { Head, Link } from '@inertiajs/vue3';
import MarketingLayout from '@/Layouts/MarketingLayout.vue';

defineProps({
    plan: { type: Object, required: true },
});

const included = [
    'Unlimited clients and document requests',
    'Unlimited teammates',
    'Passwordless client portal that works on any phone',
    'Automatic stage moves and owner notifications',
    'Automatic reminders for stuck clients',
    'Approve or reject files with notes',
    'Portal preview, team uploads and client editing',
    'Full activity history on every card',
    'Private file storage with secure previews',
    'E-mail support',
];

const faqs = [
    { q: 'Do I need a card to start the trial?', a: 'No. Sign up, use everything for the trial period, and only subscribe if RelayDeck works for you.' },
    { q: 'If I subscribe during the trial, when am I charged?', a: 'Not until the trial ends. Razorpay sets up the mandate now and takes the first payment on the day your trial would have ended.' },
    { q: 'Which payment methods work?', a: 'UPI AutoPay, debit and credit cards, and net banking (e-mandate), all through Razorpay.' },
    { q: 'Can I cancel?', a: 'Yes, any time from the Billing page. You keep access until the end of the month you have paid for, and you are not charged again.' },
    { q: 'What happens to my data if I stop paying?', a: 'Nothing is deleted. Your board becomes read-only and clients can still upload. Subscribe again to carry on, or delete your workspace from your profile whenever you like.' },
    { q: 'Do you offer refunds?', a: 'Payments for a month that has started are not refunded, but if you were charged by mistake or twice, we refund it in full. See the cancellation and refund policy for details.' },
];
</script>

<template>
    <Head title="Pricing" />

    <MarketingLayout>
        <section class="mx-auto max-w-4xl px-6 pt-20 text-center">
            <p class="eyebrow text-gold">Pricing</p>
            <h1 class="mt-4 text-5xl font-bold leading-[1] text-ink sm:text-7xl">Simple pricing. <span class="text-gradient">One plan.</span></h1>
            <p class="mx-auto mt-6 max-w-2xl text-lg text-gray-500">
                Try every feature free for {{ plan.trial_days }} days. After that, one flat monthly price for your whole team.
            </p>
        </section>

        <section class="mx-auto mt-14 max-w-4xl px-6">
            <div class="grid overflow-hidden rounded-[2rem] border border-gray-200 bg-white shadow-[0_30px_80px_-30px_rgb(6_34_45/0.3)] md:grid-cols-5">
                <div class="bg-gradient-to-b from-[#0A3442] to-ink p-8 text-white md:col-span-2 sm:p-10">
                    <p class="eyebrow text-[#D6A735]">{{ plan.name }}</p>
                    <p class="mt-6 font-display text-6xl font-bold">{{ plan.price }}</p>
                    <p class="mt-1 text-white/60">per workspace, per month</p>
                    <Link :href="route('register')" class="mt-8 inline-flex w-full items-center justify-center rounded-full bg-white px-6 py-3.5 font-semibold text-ink transition hover:bg-indigo-50">
                        Start {{ plan.trial_days }}-day free trial
                    </Link>
                    <p class="mt-4 text-center text-xs text-white/50">No card needed. Cancel any time.</p>
                </div>
                <div class="p-8 md:col-span-3 sm:p-10">
                    <h2 class="text-lg font-semibold text-ink">Everything included</h2>
                    <ul class="mt-5 grid gap-3 sm:grid-cols-1">
                        <li v-for="item in included" :key="item" class="flex gap-3 text-gray-600">
                            <svg class="mt-0.5 h-5 w-5 shrink-0 text-indigo-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                            </svg>
                            {{ item }}
                        </li>
                    </ul>
                </div>
            </div>
            <p class="mt-5 text-center text-sm text-gray-400">
                Prices in {{ plan.currency }}. Payments are processed by Razorpay; taxes are added where applicable.
            </p>
        </section>

        <section class="mx-auto mt-24 max-w-3xl px-6">
            <h2 class="text-center text-4xl font-bold text-ink">Billing questions</h2>
            <div class="mt-10 divide-y divide-gray-200 rounded-3xl border border-gray-200 bg-white">
                <details v-for="faq in faqs" :key="faq.q" class="group px-6 py-5">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-semibold text-ink">
                        {{ faq.q }}
                        <span class="text-xl text-gray-400 transition group-open:rotate-45">+</span>
                    </summary>
                    <p class="mt-3 leading-relaxed text-gray-500">{{ faq.a }}</p>
                </details>
            </div>
            <p class="mt-8 text-center text-gray-500">
                Something else? <Link href="/contact" class="font-semibold text-indigo-600 hover:text-indigo-500">Write to us</Link>.
            </p>
        </section>
    </MarketingLayout>
</template>
