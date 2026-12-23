<script setup>
import { reactive, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import Icon from '@/Components/Icon.vue';
import ZoneBadge from '@/Components/ZoneBadge.vue';
import MealThumb from '@/Components/MealThumb.vue';
import Pagination from '@/Components/Pagination.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { date, MEALS, num, time, titleCase, ZONES } from '@/lib/format';

const props = defineProps({ patient: Object, meals: Object, totals: Object, filters: Object });

const f = reactive({
    from: props.filters.from ?? '',
    to: props.filters.to ?? '',
    meal_type: [...(props.filters.meal_type ?? [])],
    zone: [...(props.filters.zone ?? [])],
    min_calories: props.filters.min_calories ?? '',
    max_calories: props.filters.max_calories ?? '',
    search: props.filters.search ?? '',
});
const loading = ref(false);
const open = ref(null);

function apply() {
    const params = { tab: 'meals', ...Object.fromEntries(Object.entries(f).filter(([, v]) => (Array.isArray(v) ? v.length : v !== '' && v !== null))) };
    router.get(route('patients.show', props.patient.id), params, {
        only: ['meals', 'mealTotals', 'filters'], preserveState: true, preserveScroll: true, replace: true,
        onStart: () => (loading.value = true), onFinish: () => (loading.value = false),
    });
}
let t;
const debounced = () => { clearTimeout(t); t = setTimeout(apply, 300); };
const toggle = (key, v) => { const i = f[key].indexOf(v); i >= 0 ? f[key].splice(i, 1) : f[key].push(v); apply(); };
/* Time period: quick choices, or a custom from/to range */
const iso = (d) => d.toISOString().slice(0, 10);
const periods = [
    { key: 'all', label: 'All time' },
    { key: 7, label: 'Last 7 days' },
    { key: 14, label: 'Last 14 days' },
    { key: 30, label: 'Last 30 days' },
    { key: 'custom', label: 'Choose dates' },
];
const detectPeriod = () => {
    if (!f.from && !f.to) return 'all';
    if (f.to === iso(new Date())) {
        for (const d of [7, 14, 30]) if (f.from === iso(new Date(Date.now() - (d - 1) * 864e5))) return d;
    }
    return 'custom';
};
const period = ref(detectPeriod());
const setPeriod = (k) => {
    period.value = k;
    if (k === 'custom') return;
    if (k === 'all') { f.from = ''; f.to = ''; } else { f.from = iso(new Date(Date.now() - (k - 1) * 864e5)); f.to = iso(new Date()); }
    apply();
};
const ZONE_HELP = { green: 'On target', yellow: 'A little over', red: 'Over target or excluded food' };
const MEAL_ICON = { breakfast: 'sun', lunch: 'utensils', dinner: 'moon', snack: 'apple' };
function reset() {
    Object.assign(f, { from: '', to: '', meal_type: [], zone: [], min_calories: '', max_calories: '', search: '' });
    period.value = 'all';
    apply();
}
const active = () => f.from || f.to || f.meal_type.length || f.zone.length || f.min_calories !== '' || f.max_calories !== '' || f.search;

// Group the current page by day for a chronological log.
const groups = (rows) => rows.reduce((acc, m) => {
    const d = m.logged_at.slice(0, 10);
    (acc[d] ??= []).push(m);
    return acc;
}, {});
const sourceIcon = { qr_menu: 'qr', photo: 'camera', manual: 'edit' };
</script>

<template>
    <div class="space-y-4">
        <section class="card overflow-hidden">
            <header class="flex items-center justify-between gap-3 border-b border-line bg-[linear-gradient(180deg,#FBFDFB,#F6FAF7)] px-6 py-4">
                <h3 class="flex items-center gap-2.5 text-[19px] font-bold"><span class="grid size-9 place-items-center rounded-[10px] bg-brand-50 text-brand"><Icon name="filter" :size="19" /></span>Filter Meals</h3>
                <button v-if="active()" type="button" class="btn-ghost text-zr hover:bg-zr-50" @click="reset"><Icon name="x" :size="18" />Clear all filters</button>
            </header>
            <div class="divide-y divide-line-2">
                <div class="filter-row px-6 py-4">
                    <span class="filter-label">Time period</span>
                    <button v-for="p in periods" :key="p.key" type="button" :class="['pill', period === p.key && 'pill-on']" @click="setPeriod(p.key)">
                        <Icon v-if="p.key === 'custom'" name="calendar" :size="18" />{{ p.label }}
                    </button>
                    <Transition enter-from-class="opacity-0 -translate-y-1" enter-active-class="transition duration-200">
                        <div v-if="period === 'custom'" class="flex w-full flex-wrap items-center gap-3 sm:pl-[130px]">
                            <label class="flex items-center gap-2.5 text-[16px] font-medium text-ink-2">From<input v-model="f.from" type="date" class="input num h-12 w-[190px]" @change="apply" /></label>
                            <label class="flex items-center gap-2.5 text-[16px] font-medium text-ink-2">To<input v-model="f.to" type="date" class="input num h-12 w-[190px]" @change="apply" /></label>
                        </div>
                    </Transition>
                </div>
                <div class="filter-row px-6 py-4">
                    <span class="filter-label">Meal</span>
                    <button v-for="(m, k) in MEALS" :key="k" type="button" :class="['pill', f.meal_type.includes(k) && 'pill-on']" @click="toggle('meal_type', k)">
                        <Icon :name="MEAL_ICON[k]" :size="18" />{{ m.label }}
                    </button>
                    <span class="text-[15.5px] text-muted">{{ f.meal_type.length ? '' : 'All meals shown' }}</span>
                </div>
                <div class="filter-row px-6 py-4">
                    <span class="filter-label">Result</span>
                    <button v-for="(z, k) in ZONES" :key="k" type="button" :title="ZONE_HELP[k]"
                        :class="['pill', f.zone.includes(k) && 'pill-on']" @click="toggle('zone', k)">
                        <span :class="['size-3 rounded-full ring-2 ring-white', z.dot]" />{{ z.label }}<span :class="['text-[15px] font-medium', f.zone.includes(k) ? 'text-white/75' : 'text-muted']">· {{ ZONE_HELP[k] }}</span>
                    </button>
                </div>
                <div class="grid gap-4 px-6 py-4 lg:grid-cols-[auto_1fr] lg:items-center">
                    <div class="filter-row">
                        <span class="filter-label">Calories</span>
                        <span class="text-[16px] text-ink-2">between</span>
                        <input v-model="f.min_calories" type="number" min="0" placeholder="0" class="input num h-12 w-[110px]" @input="debounced" />
                        <span class="text-[16px] text-ink-2">and</span>
                        <input v-model="f.max_calories" type="number" min="0" placeholder="any" class="input num h-12 w-[110px]" @input="debounced" />
                        <span class="text-[16px] text-muted">kcal</span>
                    </div>
                    <div class="relative lg:ml-6">
                        <Icon name="search" :size="20" class="absolute left-4 top-1/2 -translate-y-1/2 text-muted" />
                        <input v-model="f.search" type="search" class="input h-12 pl-12" placeholder="Search by dish name, e.g. kebap, salad" @input="debounced" />
                    </div>
                </div>
            </div>
        </section>

        <div class="grid gap-3 sm:grid-cols-4">
            <div class="card px-4 py-3"><p class="text-[15px] font-semibold text-muted">Meals</p><p class="num text-[23px] font-semibold">{{ totals?.n ?? 0 }}</p></div>
            <div class="card px-4 py-3"><p class="text-[15px] font-semibold text-muted">Avg. energy</p><p class="num text-[23px] font-semibold">{{ num(totals?.avg_kcal) }} <span class="text-[15.5px] text-muted">kcal</span></p></div>
            <div class="card px-4 py-3 sm:col-span-2">
                <p class="text-[15px] font-semibold text-muted">Zone mix</p>
                <div class="mt-2 flex h-2 overflow-hidden rounded-full bg-canvas-2">
                    <div class="bg-zg" :style="{ width: (totals?.n ? (totals.green / totals.n) * 100 : 0) + '%' }" />
                    <div class="bg-zy" :style="{ width: (totals?.n ? (totals.yellow / totals.n) * 100 : 0) + '%' }" />
                    <div class="bg-zr" :style="{ width: (totals?.n ? (totals.red / totals.n) * 100 : 0) + '%' }" />
                </div>
                <p class="num mt-1.5 text-[15px] text-muted">{{ totals?.green ?? 0 }} green · {{ totals?.yellow ?? 0 }} yellow · {{ totals?.red ?? 0 }} red</p>
            </div>
        </div>

        <section :class="['card overflow-hidden transition-opacity', loading && 'opacity-60']">
            <template v-if="meals.data.length">
                <div v-for="(rows, day) in groups(meals.data)" :key="day">
                    <div class="flex items-center justify-between border-b border-line bg-canvas px-5 py-2">
                        <span class="text-[15.5px] font-semibold text-ink-2">{{ date(day, { weekday: 'long', day: 'numeric', month: 'long' }) }}</span>
                        <span class="num text-[15px] text-muted">{{ rows.reduce((a, m) => a + m.calories, 0) }} kcal on this page</span>
                    </div>
                    <div v-for="m in rows" :key="m.id" class="border-b border-line-2 last:border-b-0">
                        <button class="flex w-full items-center gap-4 px-5 py-3 text-left hover:bg-canvas/60" @click="open = open === m.id ? null : m.id">
                            <MealThumb :meal="m" :size="46" />
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2">
                                    <span class="text-[14.5px] font-semibold text-muted">{{ MEALS[m.meal_type].label }}</span>
                                    <span class="num text-[15px] text-faint">{{ time(m.logged_at) }}</span>
                                    <span class="flex items-center gap-1 text-[14.5px] text-faint" :title="'Logged via ' + titleCase(m.source)"><Icon :name="sourceIcon[m.source]" :size="14" />{{ m.source === 'qr_menu' ? 'QR menu' : titleCase(m.source) }}<template v-if="m.restaurant"> · {{ m.restaurant.name }}</template></span>
                                </div>
                                <p class="truncate text-[16.5px] font-semibold">{{ m.title }}</p>
                            </div>
                            <div class="hidden gap-5 text-right sm:flex">
                                <div><p class="num text-[16.5px] font-semibold">{{ m.calories }}</p><p class="text-[14px] text-faint">kcal</p></div>
                                <div><p class="num text-[16px]">{{ num(m.protein_g) }}</p><p class="text-[14px] text-faint">P g</p></div>
                                <div><p class="num text-[16px]">{{ num(m.carbs_g) }}</p><p class="text-[14px] text-faint">C g</p></div>
                                <div><p class="num text-[16px]">{{ num(m.fat_g) }}</p><p class="text-[14px] text-faint">F g</p></div>
                            </div>
                            <ZoneBadge :zone="m.zone" class="w-[74px] justify-center" />
                            <Icon name="chevron-down" :size="18" :class="['text-faint transition', open === m.id && 'rotate-180']" />
                        </button>
                        <div v-if="open === m.id" class="grid gap-4 bg-canvas/50 px-5 pb-4 pt-1 sm:grid-cols-[1fr_1fr]">
                            <div>
                                <p class="eyebrow mb-1.5">Zone reasoning</p>
                                <ul class="space-y-1 text-[16px] text-ink-2"><li v-for="r in m.zone_reasons" :key="r" class="flex gap-2"><span :class="['dot mt-[7px] shrink-0', ZONES[m.zone].dot]" />{{ r }}</li></ul>
                                <p v-if="m.notes" class="mt-3 text-[16px] italic text-muted">“{{ m.notes }}”</p>
                            </div>
                            <div v-if="m.items?.length">
                                <p class="eyebrow mb-1.5">Items</p>
                                <ul class="divide-y divide-line-2 rounded-[10px] border border-line bg-surface text-[16px]">
                                    <li v-for="(it, i) in m.items" :key="i" class="flex justify-between gap-3 px-3 py-2"><span><span v-if="it.quantity && it.quantity !== 1" class="num">{{ it.quantity }}× </span>{{ it.name }} <span class="text-faint">· {{ it.portion ?? 'regular' }}</span></span><span class="num text-muted">{{ it.calories ?? '—' }} kcal</span></li>
                                </ul>
                                <p class="num mt-2 text-[15px] text-muted">Fibre {{ num(m.fiber_g, 1) }} g · Sodium {{ num(m.sodium_mg) }} mg<template v-if="m.micronutrients"> · Saturates {{ num(m.micronutrients.FASAT, 1) }} g · Sugars {{ num(m.micronutrients.SUGAR, 1) }} g</template></p>
                                <p v-if="m.restaurant" class="mt-1 text-[14.5px] text-muted">Values declared by the restaurant on its QR menu.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </template>
            <EmptyState v-else icon="utensils" title="No Meals Match These Filters" text="Widen the date range or clear a filter." />
            <Pagination :meta="meals" :only="['meals', 'mealTotals', 'filters']" />
        </section>
    </div>
</template>
