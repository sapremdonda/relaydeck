<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

const page = usePage();
const billing = computed(() => page.props.billing);
const isOwner = computed(() => page.props.auth.user?.role === 'owner');
const onBillingPage = computed(() => route().current('billing.show'));

const banner = computed(() => {
    const b = billing.value;
    if (!b || onBillingPage.value) return null;

    if (!b.has_access) {
        return {
            tone: 'bg-rose-600 text-white',
            text: b.status ? 'Your subscription has ended, so the board is read-only.' : 'Your free trial has ended, so the board is read-only.',
            extra: 'Clients can still upload documents.',
            cta: isOwner.value ? 'Subscribe' : null,
        };
    }

    if (b.status === 'pending') {
        return { tone: 'bg-amber-400 text-ink', text: 'Your last payment failed. Razorpay is retrying.', cta: isOwner.value ? 'Fix payment' : null };
    }

    if (b.on_trial && !b.subscribed) {
        const days = b.trial_days_left;
        return {
            tone: days <= 3 ? 'bg-amber-100 text-amber-900' : 'bg-indigo-50 text-indigo-900',
            text: `Free trial: ${days} ${days === 1 ? 'day' : 'days'} left.`,
            extra: isOwner.value ? "Subscribe now and you won't be charged until it ends." : null,
            cta: isOwner.value ? 'Choose plan' : null,
        };
    }

    return null;
});
</script>

<template>
    <div v-if="banner" :class="banner.tone">
        <div class="mx-auto flex max-w-screen-2xl flex-wrap items-center justify-center gap-x-3 gap-y-1 px-4 py-2 text-center text-sm sm:px-6 lg:px-8">
            <span class="font-semibold">{{ banner.text }}</span>
            <span v-if="banner.extra" class="opacity-80">{{ banner.extra }}</span>
            <Link as="button" v-if="banner.cta" :href="route('billing.show')" class="inline-flex items-center gap-1 rounded-full bg-white/90 px-3 py-0.5 text-xs font-semibold text-ink ring-1 ring-black/5 hover:bg-white">
                {{ banner.cta }} <Icon name="arrow-right" class="h-3.5 w-3.5" />
            </Link>
        </div>
    </div>
</template>
