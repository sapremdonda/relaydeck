<script setup>
import AmbientBackdrop from '@/Components/AmbientBackdrop.vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import ThemeToggle from '@/Components/ThemeToggle.vue';
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div class="bg-paper-dots relative isolate flex min-h-screen flex-col items-center px-4 pt-10 sm:justify-center sm:pt-0">
        <AmbientBackdrop />
        <ThemeToggle class="!absolute right-4 top-4" />
        <Link href="/" class="group flex items-center gap-2.5">
            <ApplicationLogo class="h-9 w-9 fill-current text-fg transition-transform duration-300 group-hover:-rotate-6" />
            <span class="text-xl font-semibold tracking-tight text-fg">RelayDeck</span>
        </Link>

        <div class="relative mt-8 w-full sm:max-w-md">
            <!-- Fanned cards behind the form -->
            <div class="glass-faint absolute inset-0 hidden -rotate-3 rounded-3xl sm:block" aria-hidden="true" />
            <div class="glass-strong animate-pop-in rounded-3xl px-6 py-8 sm:px-8">
                <slot />
            </div>
        </div>

        <p class="mt-8 font-mono text-[11px] uppercase tracking-wider text-gray-400">
            <Link href="/terms" class="hover:text-fg">Terms</Link> ·
            <Link href="/privacy" class="hover:text-fg">Privacy</Link> ·
            <Link href="/contact" class="hover:text-fg">Contact</Link>
        </p>
    </div>
</template>
