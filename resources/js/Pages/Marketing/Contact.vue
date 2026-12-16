<script setup>
import { computed } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import InputError from '@/Components/InputError.vue';
import MarketingLayout from '@/Layouts/MarketingLayout.vue';

const props = defineProps({
    operator: { type: Object, required: true },
});

const page = usePage();
const sent = computed(() => page.props.flash?.success);

const form = useForm({ name: '', email: '', topic: 'question', message: '', website: '' });

function submit() {
    form.post(route('contact.send'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}

const field = 'mt-1.5 block w-full rounded-2xl border-gray-200 bg-white px-4 py-3 text-gray-800 shadow-sm focus:border-indigo-500 focus:ring-indigo-500';
</script>

<template>
    <Head title="Contact" />

    <MarketingLayout>
        <section class="mx-auto max-w-4xl px-6 pt-20 text-center">
            <h1 class="text-5xl font-bold leading-[1] text-ink sm:text-7xl">Have an idea, a question, <span class="text-gradient">or a problem?</span></h1>
            <p class="mt-6 text-lg text-gray-500">Write to us. We read every message.</p>
        </section>

        <section class="mx-auto mt-14 grid max-w-5xl gap-8 px-6 lg:grid-cols-5">
            <div class="space-y-6 lg:col-span-2">
                <div class="rounded-3xl border border-gray-200 bg-white p-6">
                    <p class="eyebrow text-gray-400">E-mail</p>
                    <a :href="`mailto:${operator.email}`" class="mt-2 block break-all font-display text-lg font-semibold text-indigo-600 hover:text-indigo-500">{{ operator.email }}</a>
                    <p class="mt-2 text-sm text-gray-500">We usually reply within two working days.</p>
                </div>
                <div v-if="operator.address" class="rounded-3xl border border-gray-200 bg-white p-6">
                    <p class="eyebrow text-gray-400">Address</p>
                    <p class="mt-2 whitespace-pre-line text-gray-700">{{ operator.name }}<br />{{ operator.address }}</p>
                </div>
                <div class="rounded-3xl border border-gray-200 bg-white p-6">
                    <p class="eyebrow text-gray-400">Already a customer?</p>
                    <p class="mt-2 text-sm text-gray-500">For billing questions, include your workspace name so we can find your account quickly.</p>
                </div>
            </div>

            <div class="rounded-3xl border border-gray-200 bg-white p-6 sm:p-8 lg:col-span-3">
                <div v-if="sent" class="mb-6 rounded-2xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800 ring-1 ring-inset ring-emerald-600/20" role="status">
                    {{ sent }}
                </div>

                <form class="space-y-5" @submit.prevent="submit">
                    <div class="grid gap-5 sm:grid-cols-2">
                        <label class="block text-sm font-medium text-gray-700">Your name
                            <input v-model="form.name" required maxlength="120" autocomplete="name" :class="field" />
                            <InputError :message="form.errors.name" class="mt-1" />
                        </label>
                        <label class="block text-sm font-medium text-gray-700">E-mail
                            <input v-model="form.email" type="email" required maxlength="190" autocomplete="email" :class="field" />
                            <InputError :message="form.errors.email" class="mt-1" />
                        </label>
                    </div>
                    <label class="block text-sm font-medium text-gray-700">What's it about?
                        <select v-model="form.topic" :class="field">
                            <option value="question">A question about RelayDeck</option>
                            <option value="sales">Pricing or a demo</option>
                            <option value="billing">Billing or a payment</option>
                            <option value="support">Something isn't working</option>
                            <option value="other">Something else</option>
                        </select>
                    </label>
                    <label class="block text-sm font-medium text-gray-700">Message
                        <textarea v-model="form.message" required minlength="10" maxlength="5000" rows="6" :class="field" />
                        <InputError :message="form.errors.message" class="mt-1" />
                    </label>
                    <!-- Honeypot for bots; hidden from people and screen readers. -->
                    <input v-model="form.website" type="text" name="website" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true" />
                    <InputError :message="form.errors.website" />

                    <button type="submit" class="btn-primary w-full !py-3.5" :disabled="form.processing">
                        {{ form.processing ? 'Sending…' : 'Send message' }}
                    </button>
                </form>
            </div>
        </section>
    </MarketingLayout>
</template>
