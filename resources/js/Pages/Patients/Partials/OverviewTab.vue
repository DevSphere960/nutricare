<script setup>
import { computed } from 'vue';
import { Deferred } from '@inertiajs/vue3';
import Icon from '@/Components/Icon.vue';
import ScoreRing from '@/Components/ScoreRing.vue';
import Chart from '@/Components/Chart.vue';
import Skeleton from '@/Components/Skeleton.vue';
import BandBadge from '@/Components/BandBadge.vue';
import ZoneBadge from '@/Components/ZoneBadge.vue';
import MealThumb from '@/Components/MealThumb.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { dateTime, MEALS, num, signed } from '@/lib/format';

const props = defineProps({ insights: Object, goal: Object, recentMeals: Array, patient: Object });
const emit = defineEmits(['apply', 'tab']);

const first = computed(() => props.patient.name.split(' ')[0]);
const components = [
    ['calorie_accuracy', 'Eats the right amount', 'Daily calories close to the target'],
    ['protein_consistency', 'Gets enough protein', 'Reaches the daily protein target'],
    ['macro_distribution', 'Eats balanced meals', 'Right mix of protein, carbs and fat'],
    ['hydration', 'Drinks enough water', 'Reaches the daily water target'],
    ['logging_consistency', 'Logs meals regularly', 'Records meals every day'],
];
const scoreColor = (v) => (v >= 80 ? 'bg-zg' : v >= 60 ? 'bg-sea' : v >= 40 ? 'bg-zy' : 'bg-zr');
const SEV = { high: { label: 'Urgent', cls: 'bg-zr-50 text-zr', bar: 'bg-zr' }, medium: { label: 'Check soon', cls: 'bg-zy-50 text-zy', bar: 'bg-zy' }, low: { label: 'For info', cls: 'bg-canvas-2 text-ink-2', bar: 'bg-faint' } };

const ENERGY_LEGEND = [
    { label: 'Within target', color: '#2E9E5B' },
    { label: 'Too little (under 80%)', color: '#E8B04B' },
    { label: 'Too much (over 110%)', color: '#E06464' },
    { label: 'Nothing logged', color: '#E7E4DD' },
];

const weightWords = (v) => (Math.abs(v) < 0.05 ? 'Weight is stable' : `${v < 0 ? 'Losing' : 'Gaining'} ${Math.abs(v).toFixed(2)} kg a week`);

/* Plain-language version of the recommendation */
const rec = computed(() => props.insights?.recommendation);
const recText = computed(() => {
    const r = rec.value;
    if (!r) return '';
    const v = r.velocity?.slope_kg_per_week ?? 0;
    const t = r.target_velocity ?? 0;
    const goalWords = t < 0 ? `lose ${Math.abs(t)} kg a week` : t > 0 ? `gain ${t} kg a week` : 'keep weight stable';
    switch (r.status) {
        case 'adjust': {
            const up = r.proposed.calories > r.current.calories;
            return `${first.value} is ${v < 0 ? 'losing' : 'gaining'} ${Math.abs(v).toFixed(2)} kg a week, but the goal is to ${goalWords}. We suggest ${up ? 'raising' : 'lowering'} daily calories from ${num(r.current.calories)} to ${num(r.proposed.calories)} kcal.`;
        }
        case 'on_track': return `${first.value}'s weight is changing as planned (${weightWords(v).toLowerCase()}; the goal is to ${goalWords}). No change is needed.`;
        case 'adherence_first': return `Weight is not changing as planned, but ${first.value} is not yet following the current plan closely. Help with the plan first, before changing the targets.`;
        case 'floor_reached': return `Weight is not changing as planned, but calories are already at the safe minimum of ${num(r.calorie_floor)} kcal. Consider more activity or a slower weight goal instead.`;
        case 'insufficient_data': return `Not enough weigh-ins yet. At least three weigh-ins over 10 days are needed before a suggestion can be made.`;
        default: return 'Set daily and weekly goals first.';
    }
});
const MACRO_ROWS = [['calories', 'Calories', 'kcal'], ['protein_g', 'Protein', 'g'], ['carbs_g', 'Carbohydrates', 'g'], ['fat_g', 'Fat', 'g']];

const energyChart = computed(() => {
    const s = (props.insights?.series ?? []).slice(-14);
    const g = props.goal?.calories ?? 0;
    return {
        labels: s.map((d) => new Date(d.date).toLocaleDateString('en-GB', { day: 'numeric', month: 'short' })),
        datasets: [
            { type: 'bar', label: 'kcal', data: s.map((d) => d.calories), borderRadius: 5, maxBarThickness: 20,
                backgroundColor: s.map((d) => (!d.meals ? '#E7E4DD' : d.calories > g * 1.1 ? '#E06464' : d.calories < g * 0.8 ? '#E8B04B' : '#2E9E5B')) },
            { type: 'line', label: 'Daily target', data: s.map(() => g), borderColor: '#0B3B24', borderDash: [4, 4], borderWidth: 1.25, pointRadius: 0 },
        ],
    };
});

const weightChart = computed(() => {
    const w = props.insights?.weights ?? [];
    return {
        labels: w.map((d) => new Date(d.date).toLocaleDateString('en-GB', { day: 'numeric', month: 'short' })),
        datasets: [
            { label: 'Weight (kg)', data: w.map((d) => d.weight_kg), borderColor: '#2E8B57', backgroundColor: 'rgba(46,139,87,.08)', fill: true, tension: 0.35, pointRadius: 2.5, pointBackgroundColor: '#2E8B57', borderWidth: 2 },
            { label: 'Target weight', data: w.map(() => props.patient.profile.target_weight_kg), borderColor: '#94A3B8', borderDash: [4, 4], borderWidth: 1.25, pointRadius: 0 },
        ],
    };
});

const recStyles = {
    on_track: ['bg-zg-50 text-zg', 'check', 'On track'],
    adjust: ['bg-brand-50 text-brand', 'sparkles', 'Change suggested'],
    adherence_first: ['bg-zy-50 text-zy', 'alert', 'Focus on the current plan'],
    floor_reached: ['bg-zy-50 text-zy', 'shield', 'Safe minimum reached'],
    insufficient_data: ['bg-canvas-2 text-ink-2', 'info', 'Not enough data'],
    no_goal: ['bg-canvas-2 text-ink-2', 'info', 'No goals'],
};

const weeklyRows = computed(() => {
    const w = props.insights?.weekly;
    if (!w) return [];
    return [
        { label: 'Meals on target', value: w.compliance + '%', target: 'goal ' + w.compliance_target + '%', pct: w.compliance_target ? w.compliance / w.compliance_target : 0 },
        { label: 'Exercise days', value: w.active_days + ' days', target: 'goal ' + w.active_days_target, pct: w.active_days_target ? w.active_days / w.active_days_target : 1 },
        { label: 'Weight change', value: weightWords(w.weight_velocity).replace(' a week', ''), target: 'goal ' + Math.abs(w.weight_velocity_target) + ' kg / week',
            pct: w.weight_velocity_target ? Math.max(0, w.weight_velocity / w.weight_velocity_target) : 1 },
        { label: 'Calories per day', value: num(w.avg_calories) + ' kcal', target: 'goal ' + num(props.goal?.calories), pct: props.goal ? 1 - Math.abs(w.avg_calories - props.goal.calories) / props.goal.calories : 0 },
        { label: 'Water per day', value: (w.avg_water_ml / 1000).toFixed(1) + ' L', target: 'goal ' + ((props.goal?.water_ml ?? 0) / 1000).toFixed(1) + ' L', pct: props.goal ? w.avg_water_ml / props.goal.water_ml : 0 },
    ];
});
const pctColor = (p) => (p >= 0.9 ? 'bg-zg' : p >= 0.6 ? 'bg-zy' : 'bg-zr');
</script>

<template>
    <div class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_400px]">
        <div class="space-y-5">
            <!-- Adherence -->
            <section class="card card-pad rise">
                <Deferred data="insights">
                    <template #fallback><div class="flex gap-6"><div class="skeleton size-[112px] rounded-full" /><div class="flex-1 space-y-3"><div v-for="i in 5" :key="i" class="skeleton h-4" /></div></div></template>
                    <div class="flex flex-col gap-7 sm:flex-row sm:items-center">
                        <div class="flex shrink-0 flex-col items-center gap-2.5">
                            <ScoreRing :value="insights.adherence.score" :size="136" :stroke="12" label="out of 100" />
                            <BandBadge :band="insights.adherence.band" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <h2 class="card-title">How Well {{ first }} Follows the Plan</h2>
                            <p class="card-sub mb-4">Based on the last 14 days. Recent days count more.</p>
                            <ul class="stagger space-y-3">
                                <li v-for="[k, label, help] in components" :key="k" class="grid grid-cols-[minmax(0,210px)_1fr_44px] items-center gap-4">
                                    <span class="min-w-0"><span class="block text-[16px] font-semibold text-ink">{{ label }}</span><span class="block truncate text-[14px] text-muted">{{ help }}</span></span>
                                    <span class="h-2.5 overflow-hidden rounded-full bg-canvas-2"><span :class="['grow-x block h-full rounded-full', scoreColor(insights.adherence.components[k] ?? 0)]" :style="{ width: (insights.adherence.components[k] ?? 0) + '%' }" /></span>
                                    <span class="num text-right text-[17px] font-bold">{{ insights.adherence.components[k] ?? '—' }}</span>
                                </li>
                            </ul>
                            <div class="mt-5 flex flex-wrap gap-2 border-t border-line pt-4">
                                <span class="chip-neutral h-8"><Icon name="flame" :size="16" class="text-[#E07A3F]" />{{ insights.adherence.streak }} days in a row with meals logged</span>
                                <span class="chip bg-zg-50 text-zg h-8"><Icon name="leaf" :size="16" />{{ insights.adherence.green_rate ?? '—' }}% of meals on target</span>
                            </div>
                        </div>
                    </div>
                </Deferred>
            </section>

            <!-- Charts -->
            <div class="grid gap-5 lg:grid-cols-2">
                <section class="card rise [animation-delay:.08s]">
                    <div class="card-head"><div><h2 class="card-title">Calories Eaten Each Day</h2><p class="card-sub">Last 14 days. Dashed line = daily target.</p></div></div>
                    <div class="px-5 pb-5">
                        <div class="mb-3 flex flex-wrap gap-x-4 gap-y-1.5 text-[14px] text-ink-2">
                            <span v-for="l in ENERGY_LEGEND" :key="l.label" class="flex items-center gap-1.5"><span class="size-3 rounded-[4px]" :style="{ background: l.color }" />{{ l.label }}</span>
                        </div>
                        <Deferred data="insights"><template #fallback><Skeleton variant="chart" /></template><Chart type="bar" :data="energyChart" :height="210" /></Deferred>
                    </div>
                </section>
                <section class="card rise [animation-delay:.14s]">
                    <div class="card-head">
                        <div><h2 class="card-title">Weight Over Time</h2><p class="card-sub">Dashed line = target weight ({{ num(patient.profile.target_weight_kg, 1) }} kg)</p></div>
                    </div>
                    <div class="px-5 pb-5">
                        <Deferred data="insights">
                            <template #fallback><Skeleton variant="chart" /></template>
                            <p :class="['mb-3 inline-flex items-center gap-2 rounded-full px-3 py-1 text-[14.5px] font-semibold', insights.weekly.weight_velocity < -0.05 ? 'bg-zg-50 text-zg' : insights.weekly.weight_velocity > 0.05 ? 'bg-zy-50 text-zy' : 'bg-canvas-2 text-ink-2']">
                                <Icon :name="insights.weekly.weight_velocity < -0.05 ? 'trending-down' : insights.weekly.weight_velocity > 0.05 ? 'trending-up' : 'target'" :size="16" />{{ weightWords(insights.weekly.weight_velocity) }}
                            </p>
                            <Chart type="line" :data="weightChart" :height="210" />
                        </Deferred>
                    </div>
                </section>
            </div>

            <!-- Recent meals -->
            <section class="card">
                <div class="card-head">
                    <div><h2 class="card-title">Recent Meals</h2><p class="card-sub">The six most recent meals from the app</p></div>
                    <button class="btn-ghost btn-sm" @click="emit('tab', 'meals')">See All Meals <Icon name="arrow-right" :size="17" /></button>
                </div>
                <div v-if="recentMeals.length" class="grid gap-px border-t border-line bg-line sm:grid-cols-2 xl:grid-cols-3">
                    <div v-for="m in recentMeals" :key="m.id" class="flex gap-3 bg-surface p-4">
                        <MealThumb :meal="m" :size="48" />
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[14.5px] font-semibold text-muted">{{ MEALS[m.meal_type].label }}</span>
                                <ZoneBadge :zone="m.zone" compact />
                            </div>
                            <p class="mt-0.5 line-clamp-2 text-[16px] font-semibold leading-snug">{{ m.title }}</p>
                            <p class="mt-1 text-[15px] text-muted"><span class="num">{{ m.calories }} kcal · {{ num(m.protein_g) }} g protein</span></p><p class="text-[14px] text-faint">{{ dateTime(m.logged_at) }}</p>
                        </div>
                    </div>
                </div>
                <EmptyState v-else icon="utensils" title="No Meals Logged Yet" text="Meals logged in the app will show here." />
            </section>
        </div>

        <div class="space-y-5">
            <!-- Recommendation -->
            <section class="card rise [animation-delay:.1s]">
                <div class="card-head"><div><h2 class="card-title">Suggested Change</h2><p class="card-sub">Based on {{ first }}'s weight over the last 3 weeks</p></div></div>
                <div class="px-6 pb-6">
                    <Deferred data="insights">
                        <template #fallback><div class="space-y-2"><div class="skeleton h-6 w-40" /><div class="skeleton h-16" /></div></template>
                        <span :class="['chip h-8', recStyles[rec.status][0]]"><Icon :name="recStyles[rec.status][1]" :size="16" />{{ recStyles[rec.status][2] }}</span>
                        <p class="mt-3 text-[16px] leading-relaxed text-ink-2">{{ recText }}</p>
                        <table v-if="rec.proposed" class="mt-4 w-full overflow-hidden rounded-[12px] text-[15.5px] ring-1 ring-line">
                            <thead class="bg-canvas text-[14px] text-muted"><tr><th class="px-3.5 py-2 text-left font-semibold"></th><th class="px-3 py-2 text-right font-semibold">Now</th><th class="px-3.5 py-2 text-right font-semibold">Suggested</th></tr></thead>
                            <tbody>
                                <tr v-for="[k, l, u] in MACRO_ROWS" :key="k" class="border-t border-line-2">
                                    <td class="px-3.5 py-2.5 font-medium text-ink-2">{{ l }}</td>
                                    <td class="num px-3 py-2.5 text-right text-muted">{{ num(rec.current[k]) }} {{ u }}</td>
                                    <td class="num px-3.5 py-2.5 text-right font-bold" :class="rec.proposed[k] > rec.current[k] ? 'text-brand' : rec.proposed[k] < rec.current[k] ? 'text-zr' : 'text-ink'">
                                        {{ num(rec.proposed[k]) }} {{ u }}<Icon v-if="rec.proposed[k] !== rec.current[k]" :name="rec.proposed[k] > rec.current[k] ? 'arrow-up-right' : 'trending-down'" :size="15" class="ml-1 inline" />
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                        <button v-if="rec.proposed" class="btn-primary mt-4 h-12 w-full" @click="emit('apply', rec.proposed)"><Icon name="arrow-right" :size="18" />Review and Apply in Goals</button>
                        <details v-if="rec.rationale?.length || rec.bmr" class="group mt-4 rounded-[12px] border border-line bg-canvas/60 px-4 py-3 text-[15px]">
                            <summary class="flex cursor-pointer list-none items-center justify-between font-semibold text-ink-2">How this was calculated <Icon name="chevron-down" :size="18" class="transition group-open:rotate-180" /></summary>
                            <ul class="mt-2.5 list-disc space-y-1 pl-4 text-muted"><li v-for="r in rec.rationale" :key="r">{{ r }}</li></ul>
                            <dl v-if="rec.bmr" class="mt-3 grid grid-cols-2 gap-2 border-t border-line pt-3">
                                <div><dt class="text-[13.5px] text-muted">Calories burned at rest</dt><dd class="num font-semibold">{{ num(rec.bmr) }} kcal</dd></div>
                                <div><dt class="text-[13.5px] text-muted">Calories burned per day</dt><dd class="num font-semibold">{{ num(rec.tdee) }} kcal</dd></div>
                            </dl>
                        </details>
                    </Deferred>
                </div>
            </section>

            <!-- Things to watch -->
            <section class="card rise [animation-delay:.16s]">
                <div class="card-head"><div><h2 class="card-title">Things to Watch</h2><p class="card-sub">Patterns found automatically in the last two weeks</p></div></div>
                <div class="px-3 pb-3">
                    <Deferred data="insights">
                        <template #fallback><div class="px-3"><Skeleton :rows="3" /></div></template>
                        <ul v-if="insights.anomalies.length" class="stagger space-y-1">
                            <li v-for="a in insights.anomalies" :key="a.code" class="flex gap-3.5 rounded-[12px] px-3 py-3">
                                <span :class="['w-1.5 shrink-0 rounded-full', SEV[a.severity].bar]" />
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2"><p class="text-[16.5px] font-semibold">{{ a.title }}</p><span :class="['chip h-6 px-2 text-[13px]', SEV[a.severity].cls]">{{ SEV[a.severity].label }}</span></div>
                                    <p class="mt-0.5 text-[15px] leading-snug text-muted">{{ a.detail }}</p>
                                </div>
                            </li>
                        </ul>
                        <EmptyState v-else icon="check" title="Nothing to Worry About" text="Meal logging, protein, weekends, water and weight all look normal." />
                    </Deferred>
                </div>
            </section>

            <!-- Weekly goals -->
            <section class="card rise [animation-delay:.22s]">
                <div class="card-head"><div><h2 class="card-title">This Week Against the Plan</h2><p class="card-sub">The last 7 days compared with the weekly targets</p></div></div>
                <div class="px-5 pb-5">
                    <Deferred data="insights">
                        <template #fallback><div class="space-y-3"><div v-for="i in 5" :key="i" class="skeleton h-8" /></div></template>
                        <ul class="space-y-3.5">
                            <li v-for="r in weeklyRows" :key="r.label">
                                <div class="flex items-baseline justify-between text-[16px]">
                                    <span class="text-ink-2">{{ r.label }}</span>
                                    <span class="text-right"><span class="num font-bold">{{ r.value }}</span><span class="num ml-1.5 text-[14px] text-muted">{{ r.target }}</span></span>
                                </div>
                                <div class="mt-2 h-2.5 overflow-hidden rounded-full bg-canvas-2"><div :class="['grow-x h-full rounded-full', pctColor(r.pct)]" :style="{ width: Math.min(100, Math.max(3, r.pct * 100)) + '%' }" /></div>
                            </li>
                        </ul>
                    </Deferred>
                </div>
            </section>
        </div>
    </div>
</template>
