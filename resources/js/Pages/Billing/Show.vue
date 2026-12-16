<script setup>
import { computed, ref } from 'vue';
import axios from 'axios';
import { Head, router, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { formatDate } from '@/Support/format';

const props = defineProps({
    enabled: { type: Boolean, required: true },
    configured: { type: Boolean, required: true },
    plan: { type: Object, required: true },
    workspace: { type: Object, required: true },
    subscription: { type: Object, default: null },
    payments: { type: Array, default: () => [] },
    can: { type: Object, required: true },
    support_email: { type: String, default: '' },
});

const page = usePage();
const flash = computed(() => page.props.flash ?? {});
const busy = ref(false);
const error = ref(null);

const subscribed = computed(() => props.subscription?.grants_access && !props.subscription.cancel_at_period_end);
const cancelled = computed(() => props.subscription?.cancel_at_period_end && props.subscription.grants_access);

const status = computed(() => {
    const s = props.subscription;

    if (!props.enabled) return { tone: 'emerald', title: 'Billing is turned off', text: 'This installation does not charge for RelayDeck. Every feature is available.' };
    if (s?.status === 'pending') return { tone: 'amber', title: 'Payment failed, retrying', text: 'Razorpay could not take the last payment and is retrying automatically. Check that your card or UPI mandate can be charged.' };
    if (cancelled.value) return { tone: 'amber', title: 'Cancelled', text: `You keep full access until ${formatDate(s.current_period_end)}. You will not be charged again.` };
    if (s?.status === 'active') return { tone: 'emerald', title: 'Subscribed', text: s.current_period_end ? `Your next payment is on ${formatDate(s.current_period_end)}.` : 'Your subscription is active.' };
    if (s?.status === 'authenticated') return { tone: 'emerald', title: 'Subscribed', text: s.charge_at ? `Your first payment is on ${formatDate(s.charge_at)}, when the trial ends.` : 'Your first payment is taken when the trial ends.' };
    if (props.workspace.on_trial) return { tone: 'indigo', title: `Free trial: ${props.workspace.trial_days_left} ${props.workspace.trial_days_left === 1 ? 'day' : 'days'} left`, text: `Your trial ends on ${formatDate(props.workspace.trial_ends_at)}. Subscribe any time; you won't be charged until it ends.` };
    if (s?.status === 'halted') return { tone: 'rose', title: 'Subscription paused', text: 'Every retry of the last payment failed. The board is read-only until you subscribe again.' };

    return { tone: 'rose', title: 'Your free trial has ended', text: 'The board is read-only, and your clients can still upload. Subscribe to pick up where you left off.' };
});

const TONES = {
    indigo: 'bg-indigo-50 ring-indigo-600/20 text-indigo-900',
    emerald: 'bg-emerald-50 ring-emerald-600/20 text-emerald-900',
    amber: 'bg-amber-50 ring-amber-600/20 text-amber-900',
    rose: 'bg-rose-50 ring-rose-600/20 text-rose-900',
};

function loadCheckoutScript() {
    if (window.Razorpay) return Promise.resolve();

    return new Promise((resolve, reject) => {
        const script = document.createElement('script');
        script.src = 'https://checkout.razorpay.com/v1/checkout.js';
        script.onload = resolve;
        script.onerror = () => reject(new Error('Could not load Razorpay. Check your connection and try again.'));
        document.head.appendChild(script);
    });
}

async function subscribe() {
    busy.value = true;
    error.value = null;

    try {
        const [{ data }] = await Promise.all([axios.post(route('billing.checkout')), loadCheckoutScript()]);

        const checkout = new window.Razorpay({
            key: data.key,
            subscription_id: data.subscription_id,
            name: data.name,
            description: data.description,
            prefill: data.prefill,
            notes: data.notes,
            theme: { color: '#0B5A7C' },
            handler: async (response) => {
                try {
                    const { data: result } = await axios.post(route('billing.confirm'), response);
                    router.visit(result.redirect);
                } catch (e) {
                    error.value = e.response?.data?.message ?? 'We could not confirm the payment. Refresh this page in a minute.';
                    busy.value = false;
                }
            },
            modal: { ondismiss: () => (busy.value = false) },
        });

        checkout.on('payment.failed', (response) => {
            error.value = response.error?.description ?? 'The payment did not go through. Please try another method.';
        });
        checkout.open();
    } catch (e) {
        error.value = e.response?.data?.message ?? e.message ?? 'Something went wrong. Please try again.';
        busy.value = false;
    }
}

function cancel() {
    if (!window.confirm('Cancel your subscription? You keep access until the end of the period you have paid for.')) return;

    router.post(route('billing.cancel'), {}, { preserveScroll: true });
}

const included = ['Unlimited clients', 'Unlimited teammates', 'Client portal & reminders', 'Reviews, activity log & previews'];
</script>

<template>
    <Head title="Billing" />

    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-xl font-semibold leading-tight text-gray-900">Billing</h1>
            <p class="text-sm text-gray-500">Plan and payments for {{ workspace.name }}.</p>
        </template>

        <div class="mx-auto max-w-3xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
            <div v-if="flash.success" class="rounded-2xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800 ring-1 ring-inset ring-emerald-600/20" role="status">
                {{ flash.success }}
            </div>
            <div v-if="flash.error || error" class="rounded-2xl bg-rose-50 px-4 py-3 text-sm text-rose-800 ring-1 ring-inset ring-rose-600/20" role="alert">
                {{ error ?? flash.error }}
            </div>

            <!-- Status -->
            <section class="rounded-2xl px-6 py-5 ring-1 ring-inset" :class="TONES[status.tone]">
                <h2 class="text-lg font-semibold">{{ status.title }}</h2>
                <p class="mt-1 text-sm opacity-80">{{ status.text }}</p>
            </section>

            <!-- Plan -->
            <section v-if="enabled" class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-gray-200">
                <div class="flex flex-wrap items-end justify-between gap-6 p-6">
                    <div>
                        <p class="eyebrow text-gold">{{ plan.name }}</p>
                        <p class="mt-2 font-display text-4xl font-bold text-ink">
                            {{ plan.price }}<span class="text-base font-normal text-gray-500"> / month</span>
                        </p>
                        <ul class="mt-4 grid grid-cols-2 gap-x-6 gap-y-1.5 text-sm text-gray-600">
                            <li v-for="item in included" :key="item" class="flex items-center gap-2">
                                <span class="text-indigo-600">✓</span> {{ item }}
                            </li>
                        </ul>
                    </div>

                    <div v-if="can.manage" class="flex flex-col items-stretch gap-2">
                        <button
                            v-if="!subscribed"
                            type="button"
                            class="btn-primary"
                            :disabled="busy || !configured"
                            @click="subscribe"
                        >
                            {{ busy ? 'Opening Razorpay…' : cancelled ? 'Subscribe again' : 'Subscribe' }}
                        </button>
                        <button
                            v-else
                            type="button"
                            class="rounded-full px-4 py-2 text-sm font-medium text-gray-500 hover:bg-gray-100 hover:text-rose-600"
                            @click="cancel"
                        >
                            Cancel subscription
                        </button>
                        <p v-if="!subscribed && workspace.on_trial" class="text-center text-xs text-gray-500">Not charged until the trial ends</p>
                    </div>
                    <p v-else class="text-sm text-gray-500">Only the workspace owner can change the plan.</p>
                </div>

                <div v-if="can.manage && !configured && !subscribed" class="border-t border-gray-100 bg-amber-50/60 px-6 py-4 text-sm text-amber-900">
                    <strong>Payments aren't set up on this installation yet.</strong>
                    Add <code>RAZORPAY_KEY_ID</code>, <code>RAZORPAY_KEY_SECRET</code>, <code>RAZORPAY_WEBHOOK_SECRET</code> and
                    <code>RAZORPAY_PLAN_ID</code> to <code>.env</code>. The README explains how.
                </div>
                <div v-else class="border-t border-gray-100 bg-gray-50 px-6 py-3 text-xs text-gray-500">
                    Secure payments by Razorpay: UPI AutoPay, cards and net banking. Cancel any time.
                </div>
            </section>

            <!-- Payment history -->
            <section v-if="enabled" class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-gray-200">
                <h2 class="border-b border-gray-100 px-6 py-4 text-base font-semibold text-gray-900">Payment history</h2>
                <table v-if="payments.length" class="w-full text-left text-sm">
                    <thead class="text-xs uppercase tracking-wide text-gray-500">
                        <tr>
                            <th class="px-6 py-3 font-medium">Date</th>
                            <th class="px-6 py-3 font-medium">Amount</th>
                            <th class="hidden px-6 py-3 font-medium sm:table-cell">Method</th>
                            <th class="px-6 py-3 font-medium">Payment ID</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-for="payment in payments" :key="payment.id">
                            <td class="px-6 py-3 text-gray-700">{{ formatDate(payment.paid_at) }}</td>
                            <td class="px-6 py-3 font-medium text-gray-900">
                                {{ payment.amount }}
                                <span v-if="payment.status !== 'captured'" class="ml-1 text-xs capitalize text-rose-600">{{ payment.status }}</span>
                            </td>
                            <td class="hidden px-6 py-3 uppercase text-gray-500 sm:table-cell">{{ payment.method ?? '—' }}</td>
                            <td class="px-6 py-3 font-mono text-xs text-gray-500">{{ payment.id }}</td>
                        </tr>
                    </tbody>
                </table>
                <p v-else class="px-6 py-6 text-sm text-gray-500">No payments yet.</p>
            </section>

            <p class="text-center text-sm text-gray-500">
                Questions about a charge? Write to
                <a :href="`mailto:${support_email}`" class="font-medium text-indigo-600 hover:text-indigo-500">{{ support_email }}</a>
                with your payment ID. <a href="/refunds" class="underline">Refund policy</a>
            </p>
        </div>
    </AuthenticatedLayout>
</template>
