<script setup>
import { Link, usePage } from '@inertiajs/vue3';

defineProps({
    title: { type: String, default: 'Your next client could be onboarded by Friday.' },
});

const page = usePage();
</script>

<template>
    <section class="mx-auto mt-28 max-w-6xl px-5 sm:px-6">
        <div v-reveal="{ variant: 'scale' }" class="relative overflow-hidden rounded-3xl bg-indigo-600 px-6 py-14 text-center text-white sm:px-12 sm:py-20">
            <!-- Fanned cards in the background -->
            <div aria-hidden="true" class="pointer-events-none absolute -right-10 -top-10 hidden h-64 w-48 sm:block">
                <div class="absolute inset-0 rotate-[18deg] rounded-3xl border border-white/20" />
                <div class="absolute inset-0 rotate-[8deg] rounded-3xl border border-white/25" />
                <div class="absolute inset-0 -rotate-2 rounded-3xl border border-white/30 animate-float-y" />
            </div>
            <h2 class="relative mx-auto max-w-3xl font-display text-5xl leading-[0.95] sm:text-7xl">{{ title }}</h2>
            <p class="relative mt-5 text-lg text-white/80">Free for 14 days. No card. Set up in two minutes.</p>
            <div class="relative mt-9 flex flex-wrap justify-center gap-3">
                <Link v-if="!page.props.auth.user" :href="route('register')" class="btn bg-white !px-6 !py-3.5 text-ink hover:-translate-y-0.5">Start free trial <Icon name="arrow-right" class="arrow h-4 w-4" /></Link>
                <Link v-else :href="route('board.index')" class="btn bg-white !px-6 !py-3.5 text-ink hover:-translate-y-0.5">Open your board <Icon name="arrow-right" class="arrow h-4 w-4" /></Link>
                <Link href="/contact" class="btn border border-white/40 !px-6 !py-3.5 text-white hover:-translate-y-0.5 hover:bg-white/10">Talk to us</Link>
            </div>
        </div>
    </section>
</template>
