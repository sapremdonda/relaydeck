<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';

defineProps({
    items: { type: Array, required: true },
    reverse: { type: Boolean, default: false },
});

// Pause the scrolling while the ticker is off screen.
const root = ref(null);
const visible = ref(true);
let observer = null;

onMounted(() => {
    if (!('IntersectionObserver' in window)) return;
    observer = new IntersectionObserver(([entry]) => (visible.value = entry.isIntersecting));
    observer.observe(root.value);
});
onBeforeUnmount(() => observer?.disconnect());
</script>

<template>
    <div ref="root" class="group relative overflow-hidden [mask-image:linear-gradient(to_right,transparent,black_10%,black_90%,transparent)]">
        <div class="flex w-max animate-marquee will-change-transform group-hover:[animation-play-state:paused]" :class="[reverse ? '[animation-direction:reverse]' : '', visible ? '' : '[animation-play-state:paused]']">
            <template v-for="copy in 2" :key="copy">
                <ul class="flex shrink-0 items-center gap-3 pr-3" :aria-hidden="copy === 2">
                    <li v-for="item in items" :key="`${copy}-${item}`" class="flex items-center gap-3 whitespace-nowrap rounded-full border border-gray-200/80 bg-surface/70 px-4 py-2 text-sm text-gray-600">
                        <span class="h-1.5 w-1.5 rounded-full bg-accent" />
                        {{ item }}
                    </li>
                </ul>
            </template>
        </div>
    </div>
</template>
