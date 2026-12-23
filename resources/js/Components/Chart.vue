<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Chart, registerables } from 'chart.js';

Chart.register(...registerables);
Chart.defaults.font.family = "'Plus Jakarta Sans Variable', system-ui, sans-serif";
Chart.defaults.font.size = 14.5;
Chart.defaults.color = '#64748B';
Chart.defaults.borderColor = '#EFEDE7';

const props = defineProps({
    type: { type: String, default: 'line' },
    data: { type: Object, required: true },
    options: { type: Object, default: () => ({}) },
    height: { type: Number, default: 220 },
});

const canvas = ref(null);
let chart = null;

const base = () => ({
    responsive: true,
    maintainAspectRatio: false,
    // Bars and points grow in one after another
    animation: {
        duration: 900,
        easing: 'easeOutQuart',
        delay: (ctx) => (ctx.type === 'data' && ctx.mode === 'default' ? ctx.dataIndex * 40 + ctx.datasetIndex * 60 : 0),
    },
    interaction: { mode: 'index', intersect: false },
    plugins: {
        legend: { display: false },
        tooltip: {
            backgroundColor: '#0B3B24', padding: 12, cornerRadius: 10, boxPadding: 4, usePointStyle: true,
            titleFont: { weight: '600' }, bodyFont: { family: "'Plus Jakarta Sans Variable', sans-serif", size: 13.5 },
        },
    },
    scales: props.type === 'doughnut' ? {} : {
        x: { grid: { display: false }, border: { display: false }, ticks: { maxRotation: 0, autoSkipPadding: 12 } },
        y: { grid: { color: '#F1EFEA' }, border: { display: false }, ticks: { padding: 8, font: { family: "'Plus Jakarta Sans Variable', sans-serif", size: 13 } } },
    },
});

const merge = (a, b) => {
    for (const k of Object.keys(b)) {
        a[k] = b[k] && typeof b[k] === 'object' && !Array.isArray(b[k]) ? merge(a[k] ?? {}, b[k]) : b[k];
    }
    return a;
};

function render() {
    chart?.destroy();
    chart = new Chart(canvas.value, { type: props.type, data: JSON.parse(JSON.stringify(props.data)), options: merge(base(), props.options) });
}

onMounted(render);
watch(() => props.data, render, { deep: true });
onBeforeUnmount(() => chart?.destroy());
</script>

<template>
    <div class="relative" :style="{ height: height + 'px' }"><canvas ref="canvas" /></div>
</template>
