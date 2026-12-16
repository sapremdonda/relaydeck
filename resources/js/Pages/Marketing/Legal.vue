<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import MarketingLayout from '@/Layouts/MarketingLayout.vue';

const props = defineProps({
    page: { type: String, required: true },
    operator: { type: Object, required: true },
    plan: { type: Object, required: true },
    updated: { type: String, required: true },
});

const titles = {
    terms: 'Terms of Service',
    privacy: 'Privacy Policy',
    refunds: 'Cancellation & Refund Policy',
};

const title = computed(() => titles[props.page]);
</script>

<template>
    <Head :title="title" />

    <MarketingLayout>
        <article class="mx-auto max-w-3xl px-5 pt-16 sm:px-6 sm:pt-24">
            <p v-reveal class="eyebrow text-indigo-600">Legal</p>
            <h1 v-reveal="80" class="display mt-4 text-5xl sm:text-7xl">{{ title }}</h1>
            <p class="mt-4 font-mono text-xs uppercase tracking-wider text-gray-400">Last updated {{ updated }}</p>

            <nav class="mt-8 flex flex-wrap gap-2 text-sm" aria-label="Legal pages">
                <Link
                    v-for="(label, key) in titles"
                    :key="key"
                    :href="`/${key}`"
                    class="rounded-full px-4 py-1.5 ring-1 ring-inset transition"
                    :class="key === page ? 'bg-ink text-white ring-ink' : 'bg-white text-gray-600 ring-gray-200 hover:ring-ink'"
                >
                    {{ label }}
                </Link>
            </nav>

            <div v-reveal="120" class="legal mt-10 rounded-3xl border border-gray-200 bg-white p-7 leading-relaxed text-gray-600 sm:p-10">
                <!-- Terms -->
                <template v-if="page === 'terms'">
                    <p>
                        These terms govern your use of RelayDeck, the hosted client onboarding service operated by {{ operator.name }}
                        ("we", "us"). By creating an account you agree to them on behalf of yourself and the organisation you represent.
                    </p>

                    <h2>1. The service</h2>
                    <p>
                        RelayDeck lets your team request documents from your clients, collect them through private links and track each
                        client through an onboarding board. The source code is free software under the GNU AGPL-3.0; these terms cover the
                        hosted service we run, not your rights under that licence.
                    </p>

                    <h2>2. Your account</h2>
                    <p>
                        You must give accurate information and keep your password safe. The person who creates a workspace is its owner and
                        is responsible for who they invite and for everything done in that workspace.
                    </p>

                    <h2>3. Your clients' data</h2>
                    <p>
                        You decide which documents to request and from whom. You confirm that you have a lawful basis to collect and process
                        them, and that you will tell your clients how you use their information. For that data you are the data fiduciary
                        (controller) and we process it only on your instructions, to provide the service. See our
                        <Link href="/privacy">Privacy Policy</Link>.
                    </p>

                    <h2>4. Acceptable use</h2>
                    <p>
                        Do not use RelayDeck to upload malware, to collect information you are not entitled to, to harass anyone, or to
                        break any law. Do not try to break, overload or reverse-engineer the hosted service. We may suspend accounts that put
                        the service or other customers at risk.
                    </p>

                    <h2>5. Free trial and payment</h2>
                    <p>
                        New workspaces get a free {{ plan.trial_days }}-day trial without a card. After that, the service costs
                        {{ plan.price }} per workspace per month, plus applicable taxes, billed in advance through Razorpay. Subscriptions renew
                        automatically each month until cancelled. If a payment fails, Razorpay retries it; if every retry fails, your board
                        becomes read-only until you pay. We will give at least 30 days' notice by e-mail before changing the price.
                    </p>

                    <h2>6. Cancellation and termination</h2>
                    <p>
                        You can cancel any time from the Billing page; see the <Link href="/refunds">Cancellation &amp; Refund Policy</Link>.
                        You can delete your workspace, and every client and document in it, from your profile at any time. We may end the
                        service for an account that seriously breaches these terms, and will try to warn you first.
                    </p>

                    <h2>7. Availability</h2>
                    <p>
                        We work to keep RelayDeck available and your files safe, but the service is provided "as is", without guarantees of
                        uninterrupted availability. Please keep your own copies of documents you cannot afford to lose.
                    </p>

                    <h2>8. Liability</h2>
                    <p>
                        To the extent the law allows, we are not liable for indirect or consequential losses, and our total liability for any
                        claim is limited to the fees you paid us in the three months before it arose.
                    </p>

                    <h2>9. Governing law</h2>
                    <p>These terms are governed by the laws of {{ operator.jurisdiction }}, whose courts have exclusive jurisdiction.</p>

                    <h2>10. Contact</h2>
                    <p>Questions about these terms: <a :href="`mailto:${operator.email}`">{{ operator.email }}</a>.</p>
                </template>

                <!-- Privacy -->
                <template v-else-if="page === 'privacy'">
                    <p>
                        This policy explains what information RelayDeck, operated by {{ operator.name }}, collects and how it is used. We
                        collect as little as we can and never sell personal data.
                    </p>

                    <h2>1. What we collect</h2>
                    <ul>
                        <li><strong>Team accounts:</strong> name, e-mail address, hashed password, workspace name and role.</li>
                        <li><strong>Client records</strong> created by our customers: client name, company, e-mail, phone, notes, the documents they upload, and an activity history.</li>
                        <li><strong>Billing:</strong> subscription status and payment records from Razorpay. We never see or store full card, UPI or bank details.</li>
                        <li><strong>Technical data:</strong> IP addresses and timestamps for security, rate limiting and audit logs.</li>
                    </ul>

                    <h2>2. How we use it</h2>
                    <p>
                        To run the service: sign you in, show your board, send portal links, reminders and notifications, process payments,
                        keep the service secure and answer support requests. We do not use your data for advertising.
                    </p>

                    <h2>3. Documents uploaded by your clients</h2>
                    <p>
                        Files are stored privately and are only available to members of the workspace that requested them and to the client
                        holding the private link. Our customer (the agency or firm) decides what is collected and is responsible for it; we
                        process those files on their behalf.
                    </p>

                    <h2>4. Who we share it with</h2>
                    <ul>
                        <li><strong>Razorpay</strong>, to process subscription payments.</li>
                        <li>Our hosting, storage and e-mail delivery providers, only as needed to run the service.</li>
                        <li>Authorities, where the law requires it.</li>
                    </ul>

                    <h2>5. Cookies</h2>
                    <p>We use only the cookies needed to keep you signed in and protect forms. There are no tracking or advertising cookies.</p>

                    <h2>6. Retention and deletion</h2>
                    <p>
                        We keep data while your workspace exists. Deleting a client removes their documents; deleting your workspace removes
                        all of its clients and files. Payment records are kept as long as tax law requires. Backups are overwritten on a
                        rolling basis.
                    </p>

                    <h2>7. Your rights</h2>
                    <p>
                        Under India's Digital Personal Data Protection Act, 2023 and similar laws, you can ask to access, correct or erase your
                        personal data, and withdraw consent. If you are a client of one of our customers, please contact that firm first;
                        we will help them respond.
                    </p>

                    <h2>8. Security</h2>
                    <p>
                        Connections are encrypted with HTTPS, passwords are hashed, portal links use 256-bit random tokens that can be
                        revoked, and files are never publicly accessible.
                    </p>

                    <h2>9. Contact</h2>
                    <p>
                        Privacy questions or requests: <a :href="`mailto:${operator.email}`">{{ operator.email }}</a>.
                        <template v-if="operator.address"><br />Postal address: {{ operator.name }}, {{ operator.address }}.</template>
                    </p>
                </template>

                <!-- Refunds -->
                <template v-else>
                    <h2>Free trial</h2>
                    <p>
                        Every new workspace starts with a free {{ plan.trial_days }}-day trial. No payment details are needed, and nothing is
                        charged during the trial. If you subscribe during the trial, your first payment is taken when the trial ends.
                    </p>

                    <h2>Cancelling your subscription</h2>
                    <p>
                        The workspace owner can cancel at any time from <strong>Billing</strong> inside the app, or by e-mailing
                        <a :href="`mailto:${operator.email}`">{{ operator.email }}</a>. After cancelling:
                    </p>
                    <ul>
                        <li>you are not charged again;</li>
                        <li>you keep full access until the end of the month you have already paid for;</li>
                        <li>after that your board becomes read-only, and nothing is deleted unless you delete it.</li>
                    </ul>

                    <h2>Refunds</h2>
                    <p>
                        The subscription ({{ plan.price }} per month) is billed in advance, and payments for a month that has started are not
                        refunded, in full or in part. We will refund in full:
                    </p>
                    <ul>
                        <li>duplicate charges for the same period;</li>
                        <li>charges taken after you had cancelled;</li>
                        <li>charges taken because of an error on our side.</li>
                    </ul>
                    <p>
                        Write to <a :href="`mailto:${operator.email}`">{{ operator.email }}</a> within 30 days of the charge with your
                        workspace name and the Razorpay payment ID (shown on the Billing page). Approved refunds are issued to the original
                        payment method within 5–7 working days; your bank may take a little longer to show it.
                    </p>

                    <h2>Delivery of the service</h2>
                    <p>
                        RelayDeck is an online service. There is nothing to ship: access is available immediately after sign-up and stays
                        active while your trial or subscription is current.
                    </p>
                </template>
            </div>
        </article>
    </MarketingLayout>
</template>

<style scoped>
.legal :deep(h2) {
    @apply mb-3 mt-10 font-display text-3xl font-normal text-ink first:mt-0;
}

.legal :deep(p) {
    @apply mb-4;
}

.legal :deep(ul) {
    @apply mb-4 list-disc space-y-2 pl-5;
}

.legal :deep(a) {
    @apply font-medium text-ink underline decoration-indigo-300 underline-offset-4 hover:decoration-indigo-600;
}

.legal :deep(strong) {
    @apply font-semibold text-gray-800;
}
</style>
