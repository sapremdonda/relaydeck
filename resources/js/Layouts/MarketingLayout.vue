<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import AmbientBackdrop from '@/Components/AmbientBackdrop.vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import ThemeToggle from '@/Components/ThemeToggle.vue';

const page = usePage();
const menuOpen = ref(false);
const scrolled = ref(false);

const nav = [
    { label: 'Features', href: '/features' },
    { label: 'How it works', href: '/how-it-works' },
    { label: 'Pricing', href: '/pricing' },
    { label: 'Contact', href: '/contact' },
];

const isActive = (href) => page.url === href || page.url.startsWith(`${href}?`) || page.url.startsWith(`${href}#`);
const user = computed(() => page.props.auth.user);

// Only touch reactive state when the value actually changes.
const onScroll = () => {
    const next = window.scrollY > 8;
    if (next !== scrolled.value) scrolled.value = next;
};
onMounted(() => {
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
});
onBeforeUnmount(() => window.removeEventListener('scroll', onScroll));

// Lock page scroll behind the mobile menu.
watch(menuOpen, (open) => (document.body.style.overflow = open ? 'hidden' : ''));
watch(() => page.url, () => (menuOpen.value = false));

const year = new Date().getFullYear();
</script>

<template>
    <div class="relative isolate min-h-screen text-gray-800">
        <AmbientBackdrop />
        <header
            class="sticky top-0 z-40 transition-[background,box-shadow] duration-300"
            :class="scrolled || menuOpen ? 'glass !rounded-none' : ''"
        >
            <nav class="mx-auto flex h-16 max-w-6xl items-center justify-between px-5 sm:px-6" aria-label="Main">
                <Link href="/" class="group flex items-center gap-2.5" aria-label="RelayDeck home">
                    <ApplicationLogo class="h-8 w-8 fill-current text-fg transition-transform duration-300 group-hover:-rotate-6" />
                    <span class="text-[17px] font-semibold tracking-tight text-fg">RelayDeck</span>
                </Link>

                <ul class="hidden items-center gap-1 md:flex">
                    <li v-for="item in nav" :key="item.href">
                        <Link
                            :href="item.href"
                            class="relative rounded-lg px-3.5 py-2 text-sm font-medium transition-colors"
                            :class="isActive(item.href) ? 'text-fg' : 'text-gray-500 hover:text-fg'"
                        >
                            {{ item.label }}
                            <span
                                class="absolute inset-x-3.5 -bottom-0.5 h-[2px] origin-left rounded-full bg-accent transition-transform duration-300"
                                :class="isActive(item.href) ? 'scale-x-100' : 'scale-x-0'"
                            />
                        </Link>
                    </li>
                </ul>

                <div class="flex items-center gap-2">
                    <ThemeToggle />
                    <template v-if="!user">
                        <Link :href="route('login')" class="hidden rounded-lg px-3 py-2 text-sm font-medium text-gray-600 hover:text-fg sm:block">Log in</Link>
                        <Link as="button" :href="route('register')" class="btn-primary hidden !py-2.5 sm:inline-flex">Start free trial <Icon name="arrow-right" class="arrow h-4 w-4" /></Link>
                    </template>
                    <Link as="button" v-else :href="route('board.index')" class="btn-ink hidden !py-2.5 sm:inline-flex">Open board <Icon name="arrow-right" class="arrow h-4 w-4" /></Link>

                    <button
                        type="button"
                        class="relative h-10 w-10 rounded-lg text-fg hover:bg-gray-100 md:hidden"
                        :aria-expanded="menuOpen"
                        aria-label="Menu"
                        @click="menuOpen = !menuOpen"
                    >
                        <span class="absolute left-2.5 h-[2px] w-5 rounded bg-current transition-all duration-300" :class="menuOpen ? 'top-[19px] rotate-45' : 'top-[14px]'" />
                        <span class="absolute left-2.5 top-[19px] h-[2px] w-5 rounded bg-current transition-opacity duration-200" :class="menuOpen ? 'opacity-0' : ''" />
                        <span class="absolute left-2.5 h-[2px] w-5 rounded bg-current transition-all duration-300" :class="menuOpen ? 'top-[19px] -rotate-45' : 'top-[24px]'" />
                    </button>
                </div>
            </nav>

            <!-- Mobile menu -->
            <Transition
                enter-active-class="transition duration-300 ease-out"
                enter-from-class="opacity-0 -translate-y-2"
                leave-active-class="transition duration-200 ease-in"
                leave-to-class="opacity-0 -translate-y-2"
            >
                <div v-if="menuOpen" class="glass-strong h-[calc(100dvh-4rem)] overflow-y-auto !rounded-none px-5 pb-10 pt-6 md:hidden">
                    <ul class="space-y-1">
                        <li
                            v-for="(item, index) in nav"
                            :key="item.href"
                            class="animate-pop-in"
                            :style="{ animationDelay: `${60 + index * 55}ms` }"
                        >
                            <Link :href="item.href" class="flex items-center justify-between border-b border-gray-200 py-4 font-display text-4xl text-fg">
                                {{ item.label }}
                                <Icon name="arrow-right" class="h-6 w-6" :class="isActive(item.href) ? 'text-accent' : 'text-gray-300'" />
                            </Link>
                        </li>
                    </ul>
                    <div class="mt-8 grid gap-3 animate-pop-in" style="animation-delay: 300ms">
                        <template v-if="!user">
                            <Link as="button" :href="route('register')" class="btn-primary !py-3.5">Start free trial <Icon name="arrow-right" class="arrow h-4 w-4" /></Link>
                            <Link as="button" :href="route('login')" class="btn-outline !py-3.5">Log in</Link>
                        </template>
                        <Link as="button" v-else :href="route('board.index')" class="btn-ink !py-3.5">Open board <Icon name="arrow-right" class="arrow h-4 w-4" /></Link>
                    </div>
                </div>
            </Transition>
        </header>

        <main class="animate-pop-in">
            <slot />
        </main>

        <footer class="mt-28 border-t border-transparent bg-ink text-[#C9BFB0] dark:border-white/10">
            <div class="mx-auto max-w-6xl px-5 py-16 sm:px-6">
                <div class="flex flex-col justify-between gap-10 border-b border-white/10 pb-14 lg:flex-row lg:items-end">
                    <p class="font-display text-5xl leading-[0.95] text-white sm:text-7xl">
                        Hand it over.<br /><span class="italic text-accent">We'll take it from here.</span>
                    </p>
                    <p class="max-w-xs text-[#A39887]">Questions before you start? <Link href="/contact" class="link-underline text-white">Write to us</Link>. We read every message.</p>
                </div>

                <div class="grid gap-10 pt-12 sm:grid-cols-2 lg:grid-cols-5">
                    <div class="lg:col-span-2">
                        <Link href="/" class="flex items-center gap-2.5">
                            <ApplicationLogo class="h-8 w-8 fill-current text-white" />
                            <span class="text-[17px] font-semibold text-white">RelayDeck</span>
                        </Link>
                        <p class="mt-4 max-w-xs text-sm leading-relaxed text-[#A39887]">
                            Client onboarding and document collection for agencies, CAs and consultants. Made in India, open source.
                        </p>
                    </div>
                    <div>
                        <h2 class="eyebrow text-[#8C8172]">Product</h2>
                        <ul class="mt-4 space-y-3 text-sm">
                            <li><Link href="/features" class="link-underline hover:text-white">Features</Link></li>
                            <li><Link href="/how-it-works" class="link-underline hover:text-white">How it works</Link></li>
                            <li><Link href="/pricing" class="link-underline hover:text-white">Pricing</Link></li>
                        </ul>
                    </div>
                    <div>
                        <h2 class="eyebrow text-[#8C8172]">Company</h2>
                        <ul class="mt-4 space-y-3 text-sm">
                            <li><Link href="/contact" class="link-underline hover:text-white">Contact</Link></li>
                            <li><Link :href="route('login')" class="link-underline hover:text-white">Log in</Link></li>
                            <li><Link :href="route('register')" class="link-underline hover:text-white">Sign up</Link></li>
                        </ul>
                    </div>
                    <div>
                        <h2 class="eyebrow text-[#8C8172]">Legal</h2>
                        <ul class="mt-4 space-y-3 text-sm">
                            <li><Link href="/terms" class="link-underline hover:text-white">Terms of Service</Link></li>
                            <li><Link href="/privacy" class="link-underline hover:text-white">Privacy Policy</Link></li>
                            <li><Link href="/refunds" class="link-underline hover:text-white">Cancellation &amp; Refunds</Link></li>
                        </ul>
                    </div>
                </div>

                <div class="mt-14 flex flex-wrap items-center justify-between gap-3 font-mono text-[11px] uppercase tracking-wider text-[#8C8172]">
                    <p>© {{ year }} RelayDeck · AGPL-3.0</p>
                    <p>Payments secured by Razorpay</p>
                </div>
            </div>
        </footer>
    </div>
</template>
