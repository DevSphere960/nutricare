<script setup>
import { computed } from 'vue';

const props = defineProps({
    name: { type: String, default: '' },
    initials: { type: String, default: '' },
    src: { type: String, default: null },
    size: { type: Number, default: 32 },
});

// Stable, muted tint per person (no neon).
const TINTS = [
    ['#E6EFE7', '#2F6B3F'], ['#E3EEF0', '#25646B'], ['#F1EADC', '#7A5A1E'], ['#EDE6EF', '#5E4570'],
    ['#E7EAF1', '#3E4C6E'], ['#F3E5E2', '#82443A'], ['#E6EEE9', '#3B6553'], ['#EFEBE3', '#5E5546'],
];
const tint = computed(() => {
    let h = 0;
    for (const c of props.name || props.initials) h = (h * 31 + c.charCodeAt(0)) >>> 0;
    return TINTS[h % TINTS.length];
});
const label = computed(() => props.initials || (props.name || '?').split(/\s+/).map((p) => p[0]).slice(0, 2).join('').toUpperCase());
</script>

<template>
    <span class="relative inline-flex shrink-0 items-center justify-center overflow-hidden rounded-full font-semibold select-none"
        :style="{ width: size + 'px', height: size + 'px', fontSize: Math.round(size * 0.36) + 'px', background: tint[0], color: tint[1] }">
        <img v-if="src" :src="src" :alt="name" class="size-full object-cover" />
        <span v-else>{{ label }}</span>
    </span>
</template>
