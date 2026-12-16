<script setup>
import { Head } from '@inertiajs/vue3';
import MarketingLayout from '@/Layouts/MarketingLayout.vue';
import CtaBand from '@/Components/Marketing/CtaBand.vue';
import DemoGuard from '@/Components/Marketing/DemoGuard.vue';
import DemoPortal from '@/Components/Marketing/DemoPortal.vue';
import DemoReminder from '@/Components/Marketing/DemoReminder.vue';
import DemoReview from '@/Components/Marketing/DemoReview.vue';
import DemoTeam from '@/Components/Marketing/DemoTeam.vue';

const rows = [
    {
        tag: 'Client portal',
        title: 'A link instead of a login.',
        text: 'Every client gets a private, unguessable link. It opens a checklist built for phones: what you need, what they have sent, and what to fix. Links can be re-sent or rotated in one click, and they expire on their own.',
        points: ['Works on any phone, nothing to install', 'Clear notes when a file is rejected', 'PDFs, photos, Word, Excel up to 20 MB'],
        demo: DemoPortal,
    },
    {
        tag: 'Guarded stages',
        title: 'Cards only move when they’re ready.',
        text: 'Under Review and Approved are guarded. A card can’t get there while required documents are missing or unapproved, and it moves into review by itself the moment the last file lands. Owners can override, and the reason is recorded.',
        points: ['Automatic move when the checklist completes', 'Owner-only override with a logged reason', 'Rejecting a required file sends the card back'],
        demo: DemoGuard,
    },
    {
        tag: 'Reminders',
        title: 'Chasing, handled.',
        text: 'If a client goes quiet for 48 hours, RelayDeck e-mails them a short reminder listing exactly what is still missing, with their link. It won’t nag: one reminder per quiet spell.',
        points: ['Sent from your firm’s name', 'Replies land in your inbox', 'Stops as soon as they finish'],
        demo: DemoReminder,
    },
    {
        tag: 'Review',
        title: 'Approve or reject in seconds.',
        text: 'Open a card to preview every file in place. Approve it, or reject it with a note the client sees straight away. If someone sends a file on WhatsApp instead, upload it for them.',
        points: ['Inline previews for PDFs and photos', 'Version history on every re-upload', 'Upload on the client’s behalf'],
        demo: DemoReview,
    },
    {
        tag: 'Team',
        title: 'Everyone on the same page.',
        text: 'Invite colleagues with a link. Everyone shares one board, and every move, upload, approval and reminder is written to the card’s activity log, so you always know who did what.',
        points: ['Invite by e-mail or link', 'Owner and member roles', 'Full activity history per client'],
        demo: DemoTeam,
    },
];

const extras = [
    { title: 'Portal preview', text: 'See exactly what a client sees, without counting as their visit.' },
    { title: 'Needs-attention filters', text: 'One click shows what is waiting for you, stuck, or rejected.' },
    { title: 'Edit client details', text: 'Fix a mistyped e-mail and the link goes to the right address.' },
    { title: 'Link rotation', text: 'Invalidate a shared link instantly and send a fresh one.' },
    { title: 'Private storage', text: 'Files are never public. Only your team and that client can open them.' },
    { title: 'Nothing gets lost', text: 'If a plan lapses the board goes read-only. Clients can still upload.' },
    { title: 'Your name on every e-mail', text: 'Clients see your firm, and replies come to you.' },
    { title: 'Open source', text: 'AGPL-licensed. Read the code, or run it yourself.' },
];
</script>

<template>
    <Head title="Features" />

    <MarketingLayout>
        <section class="bg-paper-dots">
            <div class="mx-auto max-w-6xl px-5 pb-20 pt-16 sm:px-6 sm:pt-24">
                <p v-reveal class="eyebrow text-indigo-600">Features</p>
                <h1 v-reveal="80" class="display mt-5 max-w-4xl text-6xl sm:text-8xl">
                    Everything between <span class="italic text-indigo-600">“hello”</span> and <span class="italic text-indigo-600">“we’re live”.</span>
                </h1>
                <p v-reveal="160" class="mt-7 max-w-xl text-lg leading-relaxed text-gray-600">
                    The tools a busy firm actually needs to get new clients set up, and nothing you will have to learn twice.
                </p>
            </div>
        </section>

        <section class="mx-auto max-w-6xl space-y-28 px-5 pt-20 sm:px-6">
            <div v-for="(row, index) in rows" :key="row.tag" class="grid items-center gap-12 lg:grid-cols-2">
                <div v-reveal="{ variant: 'left' }" :class="index % 2 ? 'lg:order-2' : ''">
                    <p class="eyebrow flex items-center gap-3 text-gray-500">
                        <span class="font-mono text-indigo-600">0{{ index + 1 }}</span>
                        <span class="h-px w-8 bg-gray-300" />
                        {{ row.tag }}
                    </p>
                    <h2 class="display mt-5 text-5xl sm:text-6xl">{{ row.title }}</h2>
                    <p class="mt-5 text-lg leading-relaxed text-gray-600">{{ row.text }}</p>
                    <ul class="mt-6 space-y-2.5">
                        <li v-for="point in row.points" :key="point" class="flex items-start gap-3 text-gray-700">
                            <span class="mt-2 h-1.5 w-1.5 shrink-0 rotate-45 bg-accent" />
                            {{ point }}
                        </li>
                    </ul>
                </div>
                <div v-reveal="{ delay: 120, variant: 'scale' }" class="flex min-h-[22rem] items-center justify-center rounded-3xl bg-gray-100 p-8" :class="index % 2 ? 'lg:order-1' : ''">
                    <component :is="row.demo" />
                </div>
            </div>
        </section>

        <section class="mx-auto mt-32 max-w-6xl px-5 sm:px-6">
            <h2 v-reveal class="display text-5xl sm:text-6xl">And the small things <span class="italic text-indigo-600">that add up.</span></h2>
            <div class="mt-12 grid gap-px overflow-hidden rounded-3xl border border-gray-200 bg-gray-200 sm:grid-cols-2 lg:grid-cols-4">
                <div v-for="(extra, index) in extras" :key="extra.title" v-reveal="(index % 4) * 70" class="group bg-white p-7 transition hover:bg-indigo-50/60">
                    <span class="block h-2 w-2 rotate-45 bg-accent transition-transform duration-300 group-hover:rotate-[225deg]" />
                    <h3 class="mt-5 font-semibold text-ink">{{ extra.title }}</h3>
                    <p class="mt-1.5 text-sm leading-relaxed text-gray-500">{{ extra.text }}</p>
                </div>
            </div>
        </section>

        <CtaBand title="See it with your own clients." />
    </MarketingLayout>
</template>
