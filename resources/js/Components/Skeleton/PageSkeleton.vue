<script setup>
/**
 * Full-page skeletons, one per kind of page. They mirror each page's real
 * structure (bars, columns, cards) so the swap to real content feels calm.
 */
import AmbientBackdrop from '@/Components/AmbientBackdrop.vue';

defineProps({
    variant: { type: String, default: 'site' },
});

// Varied widths so the placeholders read like real content.
const cardsPerColumn = [1, 2, 1, 1, 1];
</script>

<template>
    <div class="relative isolate h-full w-full" aria-hidden="true">
        <AmbientBackdrop />

        <!-- Website pages -->
        <template v-if="variant === 'site'">
            <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-5 sm:px-6">
                <div class="flex items-center gap-2.5"><div class="skeleton h-8 w-8 rounded-lg" /><div class="skeleton h-4 w-24" /></div>
                <div class="hidden gap-6 md:flex"><div v-for="n in 4" :key="n" class="skeleton h-3.5 w-16" /></div>
                <div class="flex gap-2"><div class="skeleton h-10 w-10 rounded-full" /><div class="skeleton hidden h-10 w-36 rounded-xl sm:block" /></div>
            </div>
            <div class="mx-auto max-w-6xl px-5 pt-14 sm:px-6 sm:pt-20">
                <div class="skeleton h-7 w-56 rounded-full" />
                <div class="mt-8 space-y-4">
                    <div class="skeleton h-14 w-11/12 rounded-xl sm:h-20" />
                    <div class="skeleton h-14 w-8/12 rounded-xl sm:h-20" />
                </div>
                <div class="mt-8 space-y-3">
                    <div class="skeleton h-4 w-full max-w-xl" />
                    <div class="skeleton h-4 w-10/12 max-w-lg" />
                </div>
                <div class="mt-8 flex gap-3"><div class="skeleton h-12 w-40 rounded-xl" /><div class="skeleton h-12 w-36 rounded-xl" /></div>
                <div class="skeleton mt-14 hidden h-72 w-full rounded-3xl md:block" />
                <div class="mt-14 grid gap-5 md:hidden"><div v-for="n in 3" :key="n" class="skeleton h-28 rounded-2xl" /></div>
            </div>
        </template>

        <!-- Board -->
        <template v-else-if="variant === 'board'">
            <div class="flex h-16 items-center justify-between border-b border-gray-200/60 px-4 sm:px-6 xl:px-8">
                <div class="flex items-center gap-6"><div class="flex items-center gap-2.5"><div class="skeleton h-8 w-8 rounded-lg" /><div class="skeleton h-4 w-32" /></div><div class="skeleton hidden h-3.5 w-28 sm:block" /><div class="skeleton hidden h-3.5 w-12 sm:block" /></div>
                <div class="flex items-center gap-3"><div class="skeleton hidden h-10 w-40 rounded-full lg:block" /><div class="skeleton h-10 w-10 rounded-full" /><div class="skeleton hidden h-4 w-24 sm:block" /></div>
            </div>
            <div class="mx-auto max-w-screen-2xl px-4 py-6 sm:px-6 xl:px-8">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div class="space-y-2"><div class="skeleton h-6 w-48" /><div class="skeleton h-3.5 w-40" /></div>
                    <div class="flex gap-3"><div class="skeleton h-10 w-56 rounded-lg" /><div class="skeleton h-10 w-28 rounded-xl" /></div>
                </div>
                <div class="mt-6 flex gap-2"><div class="skeleton h-6 w-28" /><div v-for="n in 3" :key="n" class="skeleton h-6 w-36 rounded-full" /></div>
                <div class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-3 lg:grid-cols-5 xl:gap-4">
                    <div v-for="(count, col) in cardsPerColumn" :key="col" class="glass-faint min-h-[8rem] rounded-2xl p-3 lg:min-h-[calc(100vh-19rem)]">
                        <div class="flex items-center gap-2 pb-3"><div class="skeleton h-2.5 w-2.5 rounded-full" /><div class="skeleton h-4 w-24" /><div class="skeleton h-4 w-6 rounded-full" /></div>
                        <div class="space-y-2">
                            <div v-for="n in count" :key="n" class="glass space-y-3 rounded-xl p-3">
                                <div class="space-y-1.5"><div class="skeleton h-4 w-3/4" /><div class="skeleton h-3 w-1/2" /></div>
                                <div class="space-y-1.5"><div class="flex justify-between"><div class="skeleton h-2.5 w-20" /><div class="skeleton h-2.5 w-8" /></div><div class="skeleton h-1.5 w-full rounded-full" /></div>
                                <div class="skeleton h-2.5 w-16" />
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        <!-- Team, billing, profile -->
        <template v-else-if="variant === 'app'">
            <div class="flex h-16 items-center justify-between border-b border-gray-200/60 px-4 sm:px-6 xl:px-8">
                <div class="flex items-center gap-2.5"><div class="skeleton h-8 w-8 rounded-lg" /><div class="skeleton h-4 w-32" /></div>
                <div class="flex items-center gap-3"><div class="skeleton h-10 w-10 rounded-full" /><div class="skeleton hidden h-4 w-24 sm:block" /></div>
            </div>
            <div class="border-b border-gray-200/60 px-4 py-6 sm:px-6 xl:px-8"><div class="skeleton h-6 w-32" /><div class="skeleton mt-2 h-3.5 w-64" /></div>
            <div class="mx-auto max-w-3xl space-y-6 px-4 py-8 sm:px-6">
                <div v-for="n in 3" :key="n" class="glass space-y-4 rounded-2xl p-6">
                    <div class="skeleton h-5 w-44" />
                    <div class="skeleton h-3.5 w-full" />
                    <div class="skeleton h-3.5 w-9/12" />
                    <div class="flex gap-3 pt-1"><div class="skeleton h-10 flex-1 rounded-lg" /><div class="skeleton h-10 w-28 rounded-xl" /></div>
                </div>
            </div>
        </template>

        <!-- Login, sign-up, password pages -->
        <template v-else-if="variant === 'auth'">
            <div class="flex min-h-full flex-col items-center justify-center px-4">
                <div class="flex items-center gap-2.5"><div class="skeleton h-9 w-9 rounded-lg" /><div class="skeleton h-5 w-28" /></div>
                <div class="glass-strong mt-8 w-full space-y-5 rounded-3xl px-6 py-8 sm:max-w-md sm:px-8">
                    <div v-for="n in 2" :key="n" class="space-y-2"><div class="skeleton h-3.5 w-16" /><div class="skeleton h-11 w-full rounded-lg" /></div>
                    <div class="skeleton h-3.5 w-28" />
                    <div class="flex items-center justify-end gap-4"><div class="skeleton h-3.5 w-36" /><div class="skeleton h-10 w-20 rounded-xl" /></div>
                </div>
            </div>
        </template>

        <!-- Client portal -->
        <template v-else-if="variant === 'portal'">
            <div class="mx-auto flex max-w-2xl items-center gap-3 px-4 py-4">
                <div class="skeleton h-8 w-8 rounded-lg" />
                <div class="flex-1 space-y-1.5"><div class="skeleton h-4 w-40" /><div class="skeleton h-3 w-56" /></div>
                <div class="skeleton h-10 w-10 rounded-full" />
            </div>
            <div class="mx-auto max-w-2xl space-y-4 px-4 pt-6">
                <div class="glass space-y-4 rounded-3xl p-6">
                    <div class="skeleton h-9 w-10/12 rounded-lg" />
                    <div class="skeleton h-3.5 w-full" />
                    <div class="skeleton h-2 w-full rounded-full" />
                </div>
                <div v-for="n in 3" :key="n" class="glass space-y-3 rounded-3xl p-5">
                    <div class="flex justify-between"><div class="skeleton h-5 w-48" /><div class="skeleton h-5 w-20 rounded-full" /></div>
                    <div class="skeleton h-3.5 w-9/12" />
                    <div class="skeleton h-14 w-full rounded-lg" />
                </div>
            </div>
        </template>
    </div>
</template>
