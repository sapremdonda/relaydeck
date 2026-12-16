<script setup>
import { computed } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import InputError from '@/Components/InputError.vue';
import MarketingLayout from '@/Layouts/MarketingLayout.vue';

defineProps({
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

const topics = [
    { value: 'question', label: 'A question' },
    { value: 'sales', label: 'Pricing / demo' },
    { value: 'billing', label: 'Billing' },
    { value: 'support', label: 'Something broke' },
    { value: 'other', label: 'Something else' },
];

const field = 'mt-2 block w-full rounded-xl border-gray-300 bg-surface px-4 py-3 text-fg shadow-sm transition placeholder:text-gray-400 focus:border-fg focus:ring-0';
</script>

<template>
    <Head title="Contact" />

    <MarketingLayout>
        <section class="bg-paper-dots">
            <div class="mx-auto max-w-6xl px-5 pb-16 pt-16 sm:px-6 sm:pt-24">
                <p v-reveal class="eyebrow text-indigo-600">Contact</p>
                <h1 v-reveal="80" class="display mt-5 max-w-4xl text-6xl sm:text-8xl">
                    Pass us the baton. <span class="italic text-indigo-600">We’ll write back.</span>
                </h1>
            </div>
        </section>

        <section class="mx-auto mt-10 grid max-w-6xl gap-10 px-5 sm:px-6 lg:grid-cols-5">
            <aside v-reveal="{ variant: 'left' }" class="space-y-8 lg:col-span-2">
                <div>
                    <p class="eyebrow text-gray-400">E-mail</p>
                    <a :href="`mailto:${operator.email}`" class="link-underline mt-2 inline-block break-all font-display text-3xl text-fg">{{ operator.email }}</a>
                </div>
                <div>
                    <p class="eyebrow text-gray-400">Response time</p>
                    <p class="mt-2 text-gray-700">Usually within two working days. Billing questions get priority.</p>
                </div>
                <div v-if="operator.address">
                    <p class="eyebrow text-gray-400">Post</p>
                    <p class="mt-2 whitespace-pre-line text-gray-700">{{ operator.name }}<br />{{ operator.address }}</p>
                </div>
                <div class="rounded-2xl border border-dashed border-gray-300 p-5 text-sm text-gray-600">
                    <strong class="text-fg">Already a customer?</strong> Include your workspace name, and the Razorpay payment ID for
                    anything about a charge.
                </div>
            </aside>

            <div v-reveal="120" class="card-surface p-6 sm:p-10 lg:col-span-3">
                <Transition enter-active-class="transition duration-300" enter-from-class="opacity-0 -translate-y-1">
                    <div v-if="sent" class="mb-8 flex items-start gap-3 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
                        <Icon name="check" class="mt-0.5 h-4 w-4" />{{ sent }}
                    </div>
                </Transition>

                <form class="space-y-6" @submit.prevent="submit">
                    <fieldset>
                        <legend class="text-sm font-medium text-gray-700">What’s it about?</legend>
                        <div class="mt-2 flex flex-wrap gap-2">
                            <label
                                v-for="topic in topics"
                                :key="topic.value"
                                class="cursor-pointer rounded-full border px-4 py-2 text-sm transition"
                                :class="form.topic === topic.value ? 'border-fg bg-fg text-paper' : 'border-gray-300 text-gray-600 hover:border-fg'"
                            >
                                <input v-model="form.topic" type="radio" name="topic" :value="topic.value" class="sr-only" />
                                {{ topic.label }}
                            </label>
                        </div>
                    </fieldset>

                    <div class="grid gap-6 sm:grid-cols-2">
                        <label class="block text-sm font-medium text-gray-700">Your name
                            <input v-model="form.name" required maxlength="120" autocomplete="name" :class="field" placeholder="Priya Sharma" />
                            <InputError :message="form.errors.name" class="mt-1" />
                        </label>
                        <label class="block text-sm font-medium text-gray-700">E-mail
                            <input v-model="form.email" type="email" required maxlength="190" autocomplete="email" :class="field" placeholder="priya@firm.in" />
                            <InputError :message="form.errors.email" class="mt-1" />
                        </label>
                    </div>
                    <label class="block text-sm font-medium text-gray-700">Message
                        <textarea v-model="form.message" required minlength="10" maxlength="5000" rows="6" :class="field" placeholder="Tell us a little about your firm and what you need…" />
                        <InputError :message="form.errors.message" class="mt-1" />
                    </label>

                    <!-- Honeypot for bots; hidden from people and screen readers. -->
                    <input v-model="form.website" type="text" name="website" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true" />
                    <InputError :message="form.errors.website" />

                    <button type="submit" class="btn-ink w-full !py-4 !text-base" :disabled="form.processing">
                        {{ form.processing ? 'Sending…' : 'Send message' }} <Icon v-if="!form.processing" name="arrow-right" class="arrow h-4 w-4" />
                    </button>
                </form>
            </div>
        </section>
    </MarketingLayout>
</template>
