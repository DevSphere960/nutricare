<script setup>
import { computed } from 'vue';

const props = defineProps({
    values: { type: Array, default: () => [] },
    goal: { type: Number, default: null },
    width: { type: Number, default: 96 },
    height: { type: Number, default: 28 },
});

const geo = computed(() => {
    const v = props.values;
    if (!v.length) return null;
    const max = Math.max(...v, props.goal ?? 0) * 1.08 || 1;
    const step = props.width / Math.max(1, v.length - 1);
    const y = (n) => props.height - (n / max) * props.height;
    const pts = v.map((n, i) => [i * step, y(n)]);
    const line = pts.map((p, i) => (i ? 'L' : 'M') + p[0].toFixed(1) + ' ' + p[1].toFixed(1)).join(' ');
    return { line, area: `${line} L ${props.width} ${props.height} L 0 ${props.height} Z`, goalY: props.goal ? y(props.goal) : null, last: pts[pts.length - 1] };
});
</script>

<template>
    <svg v-if="geo" :width="width" :height="height" :viewBox="`0 0 ${width} ${height}`" preserveAspectRatio="none" class="overflow-visible">
        <defs>
            <linearGradient id="spk" x1="0" x2="0" y1="0" y2="1">
                <stop offset="0" stop-color="#166534" stop-opacity=".16" />
                <stop offset="1" stop-color="#166534" stop-opacity="0" />
            </linearGradient>
        </defs>
        <line v-if="geo.goalY !== null" x1="0" :x2="width" :y1="geo.goalY" :y2="geo.goalY" stroke="#94A3B8" stroke-dasharray="2 3" stroke-width="1" vector-effect="non-scaling-stroke" />
        <path :d="geo.area" fill="url(#spk)" />
        <path :d="geo.line" fill="none" stroke="#166534" stroke-width="1.5" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke" />
        
    </svg>
</template>
