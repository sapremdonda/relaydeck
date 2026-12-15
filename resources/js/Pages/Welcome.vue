<script setup>
import { Head, Link } from '@inertiajs/vue3';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';

defineProps({
    canLogin: { type: Boolean },
    canRegister: { type: Boolean },
});

const stages = [
    { label: 'Invited', text: 'Add a client and RelayDeck e-mails a private upload link. No account needed.' },
    { label: 'Docs Pending', text: 'The client opens the portal and uploads each requested document.' },
    { label: 'Under Review', text: 'The last required file moves the card automatically and alerts your team.' },
    { label: 'Approved', text: 'Approve or reject each file; rejections go back to the client with your note.' },
    { label: 'Live', text: 'Hand off to delivery with a full audit trail of every step.' },
];
</script>

<template>
    <Head title="Client onboarding & document collection" />

    <div class="min-h-screen bg-gradient-to-b from-indigo-50 to-white">
        <header class="mx-auto flex max-w-6xl items-center justify-between px-6 py-6">
            <div class="flex items-center gap-2">
                <ApplicationLogo class="h-9 w-9 fill-current text-indigo-600" />
                <span class="text-lg font-semibold text-gray-900">RelayDeck</span>
            </div>
            <nav v-if="canLogin" class="flex items-center gap-4 text-sm font-medium">
                <Link v-if="$page.props.auth.user" :href="route('board.index')" class="text-gray-700 hover:text-gray-900">Open board</Link>
                <template v-else>
                    <Link :href="route('login')" class="text-gray-700 hover:text-gray-900">Log in</Link>
                    <Link v-if="canRegister" :href="route('register')" class="rounded-md bg-indigo-600 px-4 py-2 text-white hover:bg-indigo-500">
                        Create a workspace
                    </Link>
                </template>
            </nav>
        </header>

        <main class="mx-auto max-w-6xl px-6 pb-24 pt-12">
            <div class="max-w-2xl">
                <h1 class="text-4xl font-bold tracking-tight text-gray-900 sm:text-5xl">
                    Client onboarding that moves itself forward.
                </h1>
                <p class="mt-6 text-lg text-gray-600">
                    A Kanban board for agencies, accountants and consultants, with a strict workflow behind every card.
                    Clients upload documents through a passwordless portal; RelayDeck handles the chasing, the hand-offs and the audit trail.
                </p>
            </div>

            <ol class="mt-16 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                <li v-for="(stage, index) in stages" :key="stage.label" class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
                    <span class="text-xs font-semibold text-indigo-600">Stage {{ index + 1 }}</span>
                    <h2 class="mt-1 font-semibold text-gray-900">{{ stage.label }}</h2>
                    <p class="mt-2 text-sm text-gray-600">{{ stage.text }}</p>
                </li>
            </ol>
        </main>

        <footer class="border-t border-gray-100 py-6 text-center text-xs text-gray-400">
            RelayDeck is open source under the AGPL-3.0 licence.
        </footer>
    </div>
</template>
