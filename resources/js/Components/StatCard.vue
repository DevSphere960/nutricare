<script setup>
import { onMounted, ref, watch } from 'vue';
import Icon from './Icon.vue';

const props = defineProps({ label: String, value: [String, Number], unit: String, note: String, icon: String, tone: { type: String, default: 'neutral' } });
const tones = {
    neutral: 'bg-canvas-2 text-ink-2',
    brand: 'bg-[image:var(--gradient-brand)] text-white shadow-[0_6px_14px_-6px_rgb(20_83_45/0.6)]',
    teal: 'bg-teal-50 text-teal',
    amber: 'bg-zy-50 text-zy',
    red: 'bg-zr-50 text-zr',
};

/* Numbers count up from zero when the card appears. */
const shown = ref(typeof props.value === 'number' ? 0 : props.value);
function animate(to) {
    if (typeof to !== 'number' || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return (shown.value = to);
    const decimals = Number.isInteger(to) ? 0 : 1;
    const start = performance.now();
    const step = (t) => {
        const p = Math.min(1, (t - start) / 800);
        const eased = 1 - Math.pow(1 - p, 3);
        shown.value = p < 1 ? +(to * eased).toFixed(decimals) : to;
        if (p < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
}
onMounted(() => animate(props.value));
watch(() => props.value, animate);
</script>

<template>
    <div class="card card-hover flex h-full flex-col p-5">
        <div class="flex items-center gap-3">
            <span v-if="icon" :class="['grid size-10 shrink-0 place-items-center rounded-[12px]', tones[tone]]"><Icon :name="icon" :size="20" /></span>
            <span class="min-w-0 truncate text-[15.5px] font-semibold text-ink-2">{{ label }}</span>
        </div>
        <div class="mt-4 flex items-baseline gap-1.5">
            <span class="num text-[38px] font-bold leading-none tracking-[-0.03em] text-ink">{{ shown ?? '—' }}</span>
            <span v-if="unit" class="text-[17px] font-semibold text-muted">{{ unit }}</span>
        </div>
        <div v-if="note || $slots.note" class="mt-auto pt-3 text-[14.5px] leading-snug text-muted"><slot name="note">{{ note }}</slot></div>
    </div>
</template>
