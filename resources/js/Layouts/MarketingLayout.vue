<script setup>
import { ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';

const page = usePage();
const menuOpen = ref(false);

const nav = [
    { label: 'Features', href: '/#features' },
    { label: 'How it works', href: '/#how-it-works' },
    { label: 'Pricing', href: '/pricing' },
    { label: 'Contact', href: '/contact' },
];

const year = new Date().getFullYear();
</script>

<template>
    <div class="bg-grid min-h-screen bg-gray-50 text-gray-800">
        <!-- Floating pill navigation -->
        <header class="sticky top-0 z-40 px-4 pt-4">
            <nav
                class="mx-auto flex max-w-6xl items-center justify-between rounded-full border border-gray-200/80 bg-white/85 py-2 pl-5 pr-2 shadow-[0_8px_30px_rgb(6_34_45/0.08)] backdrop-blur"
                aria-label="Main"
            >
                <Link href="/" class="flex items-center gap-2">
                    <ApplicationLogo class="h-7 w-7 fill-current text-indigo-600" />
                    <span class="font-display text-lg font-semibold tracking-tight text-ink">RelayDeck</span>
                </Link>

                <div class="hidden items-center gap-7 text-sm font-medium text-gray-600 md:flex">
                    <a v-for="item in nav" :key="item.label" :href="item.href" class="transition hover:text-ink">{{ item.label }}</a>
                    <span class="h-5 w-px bg-gray-200" aria-hidden="true" />
                    <Link v-if="page.props.auth.user" :href="route('board.index')" class="transition hover:text-ink">Open board</Link>
                    <Link v-else :href="route('login')" class="transition hover:text-ink">Log in</Link>
                </div>

                <div class="flex items-center gap-2">
                    <Link v-if="!page.props.auth.user" :href="route('register')" class="btn-ink hidden sm:inline-flex">Start free trial</Link>
                    <Link v-else :href="route('board.index')" class="btn-ink hidden sm:inline-flex">Go to board</Link>
                    <button
                        type="button"
                        class="rounded-full p-2 text-gray-600 hover:bg-gray-100 md:hidden"
                        :aria-expanded="menuOpen"
                        aria-label="Menu"
                        @click="menuOpen = !menuOpen"
                    >
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path v-if="!menuOpen" stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16" />
                            <path v-else stroke-linecap="round" d="M6 6l12 12M18 6 6 18" />
                        </svg>
                    </button>
                </div>
            </nav>

            <div v-if="menuOpen" class="mx-auto mt-2 max-w-6xl rounded-3xl border border-gray-200 bg-white p-4 shadow-lg md:hidden">
                <a v-for="item in nav" :key="item.label" :href="item.href" class="block rounded-xl px-3 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50" @click="menuOpen = false">
                    {{ item.label }}
                </a>
                <div class="mt-2 grid grid-cols-2 gap-2 border-t border-gray-100 pt-3">
                    <Link v-if="!page.props.auth.user" :href="route('login')" class="btn-outline !py-2.5">Log in</Link>
                    <Link v-if="!page.props.auth.user" :href="route('register')" class="btn-ink">Start free trial</Link>
                    <Link v-else :href="route('board.index')" class="btn-ink col-span-2">Go to board</Link>
                </div>
            </div>
        </header>

        <main>
            <slot />
        </main>

        <footer class="mt-24 border-t border-gray-200 bg-white/60">
            <div class="mx-auto max-w-6xl px-6 pt-14">
                <div class="grid gap-10 sm:grid-cols-2 lg:grid-cols-5">
                    <div class="lg:col-span-2">
                        <Link href="/" class="flex items-center gap-2">
                            <ApplicationLogo class="h-7 w-7 fill-current text-indigo-600" />
                            <span class="font-display text-lg font-semibold tracking-tight text-ink">RelayDeck</span>
                        </Link>
                        <p class="mt-3 max-w-xs text-sm leading-relaxed text-gray-500">
                            Client onboarding and document collection for agencies, CAs and consultants. Made in India. Open source.
                        </p>
                    </div>
                    <div>
                        <h2 class="eyebrow font-sans text-gray-500">Product</h2>
                        <ul class="mt-4 space-y-2.5 text-sm text-gray-600">
                            <li><a href="/#features" class="hover:text-ink">Features</a></li>
                            <li><Link href="/pricing" class="hover:text-ink">Pricing</Link></li>
                            <li><Link :href="route('register')" class="hover:text-ink">Start free trial</Link></li>
                            <li><Link :href="route('login')" class="hover:text-ink">Log in</Link></li>
                        </ul>
                    </div>
                    <div>
                        <h2 class="eyebrow font-sans text-gray-500">Support</h2>
                        <ul class="mt-4 space-y-2.5 text-sm text-gray-600">
                            <li><Link href="/contact" class="hover:text-ink">Contact</Link></li>
                            <li><a href="/#faq" class="hover:text-ink">FAQ</a></li>
                        </ul>
                    </div>
                    <div>
                        <h2 class="eyebrow font-sans text-gray-500">Legal</h2>
                        <ul class="mt-4 space-y-2.5 text-sm text-gray-600">
                            <li><Link href="/terms" class="hover:text-ink">Terms of Service</Link></li>
                            <li><Link href="/privacy" class="hover:text-ink">Privacy Policy</Link></li>
                            <li><Link href="/refunds" class="hover:text-ink">Cancellation &amp; Refunds</Link></li>
                        </ul>
                    </div>
                </div>

                <div class="mt-12 flex flex-wrap items-center justify-between gap-4 border-t border-gray-200 py-6 text-xs text-gray-500">
                    <p>© {{ year }} RelayDeck. Free software under the AGPL-3.0 licence.</p>
                    <p>Payments are processed securely by Razorpay.</p>
                </div>
            </div>

            <!-- Oversized outlined wordmark, as on dondasoftworks.com -->
            <div class="overflow-hidden" aria-hidden="true">
                <p
                    class="select-none text-center font-display text-[18vw] font-bold leading-[0.8] tracking-tighter text-transparent lg:text-[15rem]"
                    style="-webkit-text-stroke: 1px rgb(6 34 45 / 0.12)"
                >
                    RelayDeck
                </p>
            </div>
        </footer>
    </div>
</template>
