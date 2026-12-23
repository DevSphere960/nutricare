<script setup>
import { computed, onMounted, ref } from 'vue';

const props = defineProps({
    value: { type: Number, default: null },
    size: { type: Number, default: 64 },
    stroke: { type: Number, default: 6 },
    label: { type: String, default: '' },
});

const r = computed(() => (props.size - props.stroke) / 2);
const c = computed(() => 2 * Math.PI * r.value);
const color = computed(() => {
    const v = props.value ?? 0;
    return v >= 80 ? '#16A34A' : v >= 60 ? '#2E8B57' : v >= 40 ? '#D99A1E' : '#DC2626';
});
/* Starts empty, then draws to the score once mounted. */
const ready = ref(false);
onMounted(() => requestAnimationFrame(() => (ready.value = true)));
const offset = computed(() => c.value * (1 - (ready.value ? Math.max(0, Math.min(100, props.value ?? 0)) : 0) / 100));
</script>

<template>
    <div class="relative inline-grid place-items-center" :style="{ width: size + 'px', height: size + 'px' }">
        <svg :width="size" :height="size" class="-rotate-90">
            <circle :cx="size / 2" :cy="size / 2" :r="r" fill="none" stroke="#E6EFE9" :stroke-width="stroke" />
            <circle :cx="size / 2" :cy="size / 2" :r="r" fill="none" :stroke="color" :stroke-width="stroke" stroke-linecap="round"
                :stroke-dasharray="c" :stroke-dashoffset="offset" style="transition: stroke-dashoffset 1.1s cubic-bezier(.22,.9,.3,1)" />
        </svg>
        <div class="absolute inset-0 grid place-items-center text-center leading-none">
            <div>
                <div class="num font-bold text-ink" :style="{ fontSize: Math.max(13, Math.round(size * 0.32)) + 'px' }">{{ value ?? '—' }}</div>
                <div v-if="label" class="mt-0.5 text-[14.5px] font-medium text-muted">{{ label }}</div>
            </div>
        </div>
    </div>
</template>
