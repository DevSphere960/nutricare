<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { usePage } from '@inertiajs/vue3';
import Icon from '@/Components/Icon.vue';

/* Live clock in the clinic time zone (APP_TIMEZONE), so it matches meal times shown across the app. */
const tz = usePage().props.timezone || 'Europe/Istanbul';
const now = ref(new Date());
let timer;
onMounted(() => {
    // Tick on the second boundary so the display never lags.
    const tick = () => { now.value = new Date(); timer = setTimeout(tick, 1000 - (Date.now() % 1000)); };
    tick();
});
onBeforeUnmount(() => clearTimeout(timer));

const parts = computed(() => {
    const f = new Intl.DateTimeFormat('en-GB', { timeZone: tz, hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23', weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
    return Object.fromEntries(f.formatToParts(now.value).map((p) => [p.type, p.value]));
});
const hour = computed(() => Number(parts.value.hour));
const greeting = computed(() => (hour.value < 5 ? 'Good night' : hour.value < 12 ? 'Good morning' : hour.value < 18 ? 'Good afternoon' : 'Good evening'));
const daytime = computed(() => hour.value >= 6 && hour.value < 19);
const city = tz.split('/').pop().replace(/_/g, ' ');
</script>

<template>
    <div class="flex items-center gap-3 rounded-[14px] border border-line bg-surface py-1.5 pl-1.5 pr-4 shadow-[var(--shadow-card)]" :title="`${greeting} · ${tz}`">
        <span class="grid size-10 place-items-center rounded-[11px] bg-[image:var(--gradient-brand)] text-white">
            <Icon :name="daytime ? 'sun' : 'moon'" :size="19" />
        </span>
        <div class="leading-tight">
            <p class="num flex items-baseline text-[19px] font-bold tracking-[-0.01em] text-ink" aria-live="off">
                {{ parts.hour }}<span class="clock-colon mx-px">:</span>{{ parts.minute }}<span class="ml-1 text-[13px] font-semibold text-muted">{{ parts.second }}</span>
            </p>
            <p class="text-[13.5px] font-medium text-muted">{{ parts.weekday }}, {{ parts.day }} {{ parts.month }} {{ parts.year }} · {{ city }}</p>
        </div>
    </div>
</template>

<style scoped>
.clock-colon { animation: blink 1s steps(1) infinite; }
@keyframes blink { 50% { opacity: 0.25; } }
@media (prefers-reduced-motion: reduce) { .clock-colon { animation: none; } }
</style>
