<script setup>
import { computed } from 'vue';

/**
 * RelayDeck's icon set: minimal line icons on a 24px grid with one stroke
 * weight and rounded ends. They inherit the text colour, so they follow the
 * theme automatically. Size them with Tailwind classes (default 1em).
 */
const ICONS = {
    'arrow-right': ['M5 12h14', 'm13 6 6 6-6 6'],
    'arrow-left': ['M19 12H5', 'm11 6-6 6 6 6'],
    'arrow-up-right': ['M7 17 17 7', 'M8 7h9v9'],
    check: ['m5 12.5 4.5 4.5L19 7.5'],
    x: ['M6 6l12 12', 'M18 6 6 18'],
    plus: ['M12 5v14', 'M5 12h14'],
    bell: ['M6 10a6 6 0 0 1 12 0c0 5.5 2.5 7 2.5 7h-17S6 15.5 6 10Z', 'M10 20.5a2.2 2.2 0 0 0 4 0'],
    lock: ['M7 11h10a2 2 0 0 1 2 2v5.5a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V13a2 2 0 0 1 2-2Z', 'M8.5 11V8a3.5 3.5 0 0 1 7 0v3'],
    bolt: ['M13 3 5.5 13.5H11L10 21l7.5-10.5H12L13 3Z'],
    mail: ['M5.5 5.5h13a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-13a2 2 0 0 1-2-2v-9a2 2 0 0 1 2-2Z', 'm4 7.5 8 5.5 8-5.5'],
    upload: ['M12 15.5V4', 'M7.5 8.5 12 4l4.5 4.5', 'M5 15v3a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-3'],
    flag: ['M5.5 21V4', 'M5.5 4.5h11l-2.2 4 2.2 4h-11'],
    sparkle: ['M12 3.5c.7 4.6 2.9 6.8 7.5 7.5-4.6.7-6.8 2.9-7.5 7.5-.7-4.6-2.9-6.8-7.5-7.5 4.6-.7 6.8-2.9 7.5-7.5Z'],
};

const props = defineProps({
    name: { type: String, required: true },
    strokeWidth: { type: [Number, String], default: 1.75 },
});

const paths = computed(() => ICONS[props.name] ?? []);
</script>

<template>
    <svg
        class="h-[1em] w-[1em] shrink-0"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        :stroke-width="strokeWidth"
        stroke-linecap="round"
        stroke-linejoin="round"
        aria-hidden="true"
    >
        <path v-for="d in paths" :key="d" :d="d" />
    </svg>
</template>
