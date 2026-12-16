<script setup>
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div class="bg-paper-dots flex min-h-screen flex-col items-center px-4 pt-10 sm:justify-center sm:pt-0">
        <Link href="/" class="group flex items-center gap-2.5">
            <ApplicationLogo class="h-9 w-9 fill-current text-ink transition-transform duration-300 group-hover:-rotate-6" />
            <span class="text-xl font-semibold tracking-tight text-ink">RelayDeck</span>
        </Link>

        <div class="relative mt-8 w-full sm:max-w-md">
            <!-- Fanned cards behind the form -->
            <div class="absolute inset-0 hidden -rotate-3 rounded-3xl bg-gray-200 sm:block" aria-hidden="true" />
            <div class="relative animate-pop-in rounded-3xl border border-gray-200 bg-white px-6 py-8 shadow-[0_30px_60px_-30px_rgb(23_19_15/0.35)] sm:px-8">
                <slot />
            </div>
        </div>

        <p class="mt-8 font-mono text-[11px] uppercase tracking-wider text-gray-400">
            <Link href="/terms" class="hover:text-ink">Terms</Link> ·
            <Link href="/privacy" class="hover:text-ink">Privacy</Link> ·
            <Link href="/contact" class="hover:text-ink">Contact</Link>
        </p>
    </div>
</template>
