<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

const form = useForm({ name: '' });
</script>

<template>
    <GuestLayout>
        <Head title="Create a workspace" />

        <h1 class="text-lg font-semibold text-gray-900">You're not part of a workspace</h1>
        <p class="mt-1 text-sm text-gray-600">
            You may have been removed from a team. Ask the owner for a new invitation, or start your own workspace below.
        </p>

        <form class="mt-6 space-y-4" @submit.prevent="form.post(route('workspace.store'))">
            <div>
                <InputLabel for="name" value="Agency / workspace name" />
                <TextInput id="name" v-model="form.name" class="mt-1 block w-full" required autofocus placeholder="Acme Advisory" />
                <InputError :message="form.errors.name" class="mt-1" />
            </div>
            <PrimaryButton class="w-full justify-center" :disabled="form.processing">Create workspace</PrimaryButton>
        </form>

        <Link :href="route('logout')" method="post" as="button" class="mt-4 w-full text-center text-sm text-gray-500 hover:text-gray-700">
            Log out
        </Link>
    </GuestLayout>
</template>
