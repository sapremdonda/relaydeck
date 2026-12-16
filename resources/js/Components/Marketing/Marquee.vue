<script setup>
defineProps({
    items: { type: Array, required: true },
    reverse: { type: Boolean, default: false },
});
</script>

<template>
    <div class="group relative overflow-hidden [mask-image:linear-gradient(to_right,transparent,black_10%,black_90%,transparent)]">
        <div class="flex w-max animate-marquee group-hover:[animation-play-state:paused]" :class="reverse ? '[animation-direction:reverse]' : ''">
            <template v-for="copy in 2" :key="copy">
                <ul class="flex shrink-0 items-center gap-3 pr-3" :aria-hidden="copy === 2">
                    <li v-for="item in items" :key="`${copy}-${item}`" class="flex items-center gap-3 whitespace-nowrap rounded-full border border-gray-200 bg-white px-4 py-2 text-sm text-gray-600">
                        <span class="h-1.5 w-1.5 rounded-full bg-accent" />
                        {{ item }}
                    </li>
                </ul>
            </template>
        </div>
    </div>
</template>
