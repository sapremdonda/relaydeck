<script setup>
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    token: { type: String, required: true },
    invitation: { type: Object, required: true },
    user: { type: Object, default: null },
});

const page = usePage();
const invitationError = computed(() => page.props.errors?.invitation);

const form = useForm({ name: '', password: '', password_confirmation: '' });

const sameEmail = computed(() => props.user && props.user.email.toLowerCase() === props.invitation.email.toLowerCase());

function submit() {
    form.post(route('invitations.accept', props.token), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}

function logout() {
    router.post(route('logout'), {}, { onSuccess: () => router.visit(route('invitations.show', props.token)) });
}
</script>

<template>
    <GuestLayout>
        <Head :title="`Join ${invitation.workspace}`" />

        <h1 class="text-lg font-semibold text-gray-900">Join {{ invitation.workspace }}</h1>
        <p class="mt-1 text-sm text-gray-600">
            <template v-if="invitation.invited_by">{{ invitation.invited_by }} invited you</template>
            <template v-else>You've been invited</template>
            to manage client onboarding on RelayDeck.
        </p>

        <p v-if="invitationError" class="mt-4 rounded-md bg-rose-50 px-3 py-2 text-sm text-rose-700">{{ invitationError }}</p>

        <!-- Signed in already -->
        <div v-if="user" class="mt-6 space-y-4">
            <template v-if="sameEmail && !user.has_workspace">
                <p class="text-sm text-gray-700">You're signed in as <strong>{{ user.email }}</strong>.</p>
                <PrimaryButton class="w-full justify-center" :disabled="form.processing" @click="submit">Join the team</PrimaryButton>
            </template>
            <template v-else>
                <p class="text-sm text-gray-700">
                    You're signed in as <strong>{{ user.email }}</strong>, but this invitation is for
                    <strong>{{ invitation.email }}</strong>.
                    <template v-if="sameEmail && user.has_workspace"> Your account already belongs to another workspace.</template>
                </p>
                <button type="button" class="text-sm font-medium text-indigo-600 hover:text-indigo-500" @click="logout">
                    Log out and continue as {{ invitation.email }}
                </button>
            </template>
        </div>

        <!-- New account -->
        <form v-else class="mt-6 space-y-4" @submit.prevent="submit">
            <div>
                <InputLabel value="Email" />
                <TextInput :model-value="invitation.email" type="email" class="mt-1 block w-full bg-gray-50 text-gray-500" disabled />
            </div>
            <div>
                <InputLabel for="name" value="Your name" />
                <TextInput id="name" v-model="form.name" class="mt-1 block w-full" required autofocus autocomplete="name" />
                <InputError :message="form.errors.name" class="mt-1" />
            </div>
            <div>
                <InputLabel for="password" value="Choose a password" />
                <TextInput id="password" v-model="form.password" type="password" class="mt-1 block w-full" required autocomplete="new-password" />
                <InputError :message="form.errors.password" class="mt-1" />
            </div>
            <div>
                <InputLabel for="password_confirmation" value="Confirm password" />
                <TextInput id="password_confirmation" v-model="form.password_confirmation" type="password" class="mt-1 block w-full" required autocomplete="new-password" />
            </div>
            <PrimaryButton class="w-full justify-center" :disabled="form.processing">Create account &amp; join</PrimaryButton>
            <p class="text-center text-xs text-gray-500">
                Already have an account with this e-mail? <Link :href="route('login')" class="text-indigo-600 hover:text-indigo-500">Log in</Link>, then open the link again.
            </p>
        </form>
    </GuestLayout>
</template>
