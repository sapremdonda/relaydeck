<script setup>
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div class="bg-grid flex min-h-screen flex-col items-center bg-gray-50 px-4 pt-10 sm:justify-center sm:pt-0">
        <Link href="/" class="flex items-center gap-2">
            <ApplicationLogo class="h-9 w-9 fill-current text-indigo-600" />
            <span class="font-display text-xl font-semibold tracking-tight text-ink">RelayDeck</span>
        </Link>

        <div class="mt-8 w-full rounded-3xl border border-gray-200 bg-white px-6 py-8 shadow-[0_30px_80px_-30px_rgb(6_34_45/0.3)] sm:max-w-md sm:px-8">
            <slot />
        </div>

        <p class="mt-8 text-xs text-gray-400">
            <Link href="/terms" class="hover:text-gray-600">Terms</Link> ·
            <Link href="/privacy" class="hover:text-gray-600">Privacy</Link> ·
            <Link href="/contact" class="hover:text-gray-600">Contact</Link>
        </p>
    </div>
</template>
