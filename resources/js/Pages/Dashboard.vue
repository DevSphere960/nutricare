<script setup>
import { computed } from 'vue';
import { Deferred, Link, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Avatar from '@/Components/Avatar.vue';
import Icon from '@/Components/Icon.vue';
import ScoreRing from '@/Components/ScoreRing.vue';
import StatCard from '@/Components/StatCard.vue';
import Skeleton from '@/Components/Skeleton.vue';
import Chart from '@/Components/Chart.vue';
import Medal from '@/Components/Medal.vue';
import ZoneBadge from '@/Components/ZoneBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { ago, MEALS, time } from '@/lib/format';

const props = defineProps({ counts: Object, overview: Object, recentMeals: Array, recentAchievements: Array });

const user = usePage().props.auth.user;
const hour = new Date().getHours();
const greeting = hour < 12 ? 'Good Morning' : hour < 18 ? 'Good Afternoon' : 'Good Evening';
const firstName = user.name.replace(/^Dr\.?\s+/, '').split(' ')[0];
const today = new Date().toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });

/* Meal results per day: plain-language series names */
const ZONE_SERIES = [
    { key: 'green', label: 'On target', color: '#2E9E5B' },
    { key: 'yellow', label: 'A little over', color: '#E8B04B' },
    { key: 'red', label: 'Over target', color: '#E06464' },
];
const trendChart = computed(() => {
    const t = props.overview?.trend ?? [];
    return {
        labels: t.map((d) => new Date(d.date).toLocaleDateString('en-GB', { day: 'numeric', month: 'short' })),
        datasets: ZONE_SERIES.map((z, i) => ({
            type: 'bar', label: z.label, data: t.map((d) => d[z.key]), backgroundColor: z.color, stack: 'z', maxBarThickness: 26,
            borderRadius: i === 2 ? { topLeft: 5, topRight: 5 } : 0, borderSkipped: false,
        })),
    };
});
const MEAL_ICON = { breakfast: 'sun', lunch: 'utensils', dinner: 'moon', snack: 'apple' };
const trendOptions = { scales: { x: { stacked: true }, y: { stacked: true, ticks: { precision: 0 } } } };
const totals = computed(() => {
    const t = props.overview?.trend ?? [];
    const sum = (k) => t.reduce((a, d) => a + (d[k] ?? 0), 0);
    return { green: sum('green'), yellow: sum('yellow'), red: sum('red') };
});

/* Status mix for the adherence card */
const BANDS_UI = [
    { key: 'excellent', label: 'Excellent', color: 'bg-zg' },
    { key: 'on_track', label: 'On track', color: 'bg-sea' },
    { key: 'needs_attention', label: 'Needs attention', color: 'bg-zy' },
    { key: 'at_risk', label: 'At risk', color: 'bg-zr' },
];
const doingWell = computed(() => (props.overview?.bands?.excellent ?? 0) + (props.overview?.bands?.on_track ?? 0));

/* Patients needing attention: one row per patient, most severe first */
const SEV = { high: { label: 'Urgent', cls: 'bg-zr-50 text-zr', dot: 'bg-zr' }, medium: { label: 'Check soon', cls: 'bg-zy-50 text-zy', dot: 'bg-zy' }, low: { label: 'For info', cls: 'bg-canvas-2 text-ink-2', dot: 'bg-faint' } };
const attention = computed(() => {
    const seen = new Map();
    for (const a of props.overview?.alerts ?? []) {
        const row = seen.get(a.patient_id) ?? { ...a, more: -1 };
        row.more++;
        seen.set(a.patient_id, row);
    }
    return [...seen.values()];
});
const urgent = computed(() => attention.value.filter((a) => a.severity === 'high').length);
</script>

<template>
    <AppLayout title="Dashboard" :crumbs="[{ label: 'Clinic' }, { label: 'Dashboard' }]">
        <template #actions>
            <Link :href="route('notifications.index', { compose: 1 })" class="btn-secondary"><Icon name="bell" :size="18" />Send Notification</Link>
            <Link :href="route('patients.index', { new: 1 })" class="btn-primary"><Icon name="user-plus" :size="18" />Register Patient</Link>
        </template>

        <!-- Greeting -->
        <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-[15.5px] font-medium text-muted">{{ today }}</p>
                <h1 class="mt-1 text-[30px] font-bold tracking-[-0.03em]">{{ greeting }}, {{ firstName }} <span class="wave inline-block origin-[70%_70%]">👋</span></h1>
            </div>
            <Deferred data="overview">
                <template #fallback><span /></template>
                <p v-if="urgent" class="flex items-center gap-2.5 rounded-full bg-zr-50 px-4 py-2 text-[15.5px] font-semibold text-zr ring-1 ring-zr/15">
                    <span class="relative flex size-2.5"><span class="absolute inline-flex size-full animate-ping rounded-full bg-zr opacity-60" /><span class="relative inline-flex size-2.5 rounded-full bg-zr" /></span>
                    {{ urgent }} {{ urgent === 1 ? 'patient needs' : 'patients need' }} urgent attention
                </p>
                <p v-else class="flex items-center gap-2 rounded-full bg-zg-50 px-4 py-2 text-[15.5px] font-semibold text-zg"><Icon name="check" :size="17" />All patients are on track</p>
            </Deferred>
        </div>

        <!-- Row 1: key numbers -->
        <div class="stagger grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
            <Deferred data="overview">
                <template #fallback><div class="card card-pad"><Skeleton variant="stat" /></div></template>
                <StatCard label="Average Adherence" :value="overview.avg_adherence ?? 0" unit="/ 100" icon="target" tone="brand">
                    <template #note>
                        <span class="flex h-2 overflow-hidden rounded-full bg-canvas-2">
                            <span v-for="b in BANDS_UI" :key="b.key" :class="['grow-x block h-full', b.color]" :style="{ width: ((overview.bands[b.key] ?? 0) / Math.max(1, counts.patients)) * 100 + '%' }" :title="`${b.label}: ${overview.bands[b.key] ?? 0}`" />
                        </span>
                        <span class="mt-1.5 block"><span class="font-semibold text-ink">{{ doingWell }} of {{ counts.patients }}</span> patients follow their plan well</span>
                    </template>
                </StatCard>
            </Deferred>
            <StatCard label="My Patients" :value="counts.patients" icon="users" tone="brand" note="Active patients assigned to you, all using the mobile app" />
            <StatCard label="Meals Logged Today" :value="counts.meals_today" icon="utensils" tone="brand">
                <template #note><span class="font-semibold text-zg">{{ counts.green_today }} on target</span> so far today</template>
            </StatCard>
            <Deferred data="overview">
                <template #fallback><div class="card card-pad"><Skeleton variant="stat" /></div></template>
                <StatCard label="On-Target Meals" :value="overview.green_rate ?? 0" unit="%" icon="leaf" tone="brand">
                    <template #note>
                        <span class="mt-1 block h-2 overflow-hidden rounded-full bg-canvas-2"><span class="grow-x block h-full rounded-full bg-[image:var(--gradient-brand)]" :style="{ width: (overview.green_rate ?? 0) + '%' }" /></span>
                        <span class="mt-1.5 block">of meals in the last 7 days were green</span>
                    </template>
                </StatCard>
            </Deferred>
        </div>

        <!-- Row 2: meal results + patients needing attention -->
        <div class="mt-5 grid gap-5 xl:grid-cols-[minmax(0,1fr)_440px]">
            <section class="card rise [animation-delay:.2s]">
                <div class="card-head">
                    <div><h2 class="card-title">Meal Results, Last 14 Days</h2><p class="card-sub">Every meal your patients logged, coloured by how it compared with their target</p></div>
                </div>
                <div class="px-6 pb-5">
                    <Deferred data="overview">
                        <template #fallback><Skeleton variant="chart" /></template>
                        <div class="mb-3 flex flex-wrap gap-2.5">
                            <span v-for="z in ZONE_SERIES" :key="z.key" class="inline-flex items-center gap-2 rounded-full bg-canvas px-3 py-1.5 text-[14.5px] font-medium text-ink-2 ring-1 ring-line">
                                <span class="size-3 rounded-[4px]" :style="{ background: z.color }" />{{ z.label }}<span class="num font-bold text-ink">{{ totals[z.key] }}</span>
                            </span>
                        </div>
                        <Chart type="bar" :data="trendChart" :options="trendOptions" :height="262" />
                    </Deferred>
                </div>
            </section>

            <section class="card rise flex flex-col [animation-delay:.28s]">
                <div class="card-head">
                    <div><h2 class="card-title">Patients Needing Attention</h2><p class="card-sub">Found automatically from the last two weeks</p></div>
                </div>
                <div class="flex-1 px-3 pb-3">
                    <Deferred data="overview">
                        <template #fallback><div class="px-3"><Skeleton :rows="4" /></div></template>
                        <ul v-if="attention.length" class="stagger space-y-1">
                            <li v-for="a in attention.slice(0, 4)" :key="a.patient_id">
                                <Link :href="route('patients.show', a.patient_id)" class="group flex items-center gap-3.5 rounded-[12px] px-3 py-3 transition-colors hover:bg-brand-50/70">
                                    <div class="relative">
                                        <Avatar :name="a.patient" :size="42" />
                                        <span :class="['absolute -right-0.5 -top-0.5 size-3.5 rounded-full ring-2 ring-white', SEV[a.severity].dot, a.severity === 'high' && 'pulse-ring-red']" />
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-2">
                                            <p class="truncate text-[16.5px] font-semibold">{{ a.patient }}</p>
                                            <span :class="['chip h-6 shrink-0 px-2 text-[13px]', SEV[a.severity].cls]">{{ SEV[a.severity].label }}</span>
                                        </div>
                                        <p class="truncate text-[15px] text-ink-2">{{ a.title }}<span v-if="a.more" class="text-muted"> · +{{ a.more }} more</span></p>
                                    </div>
                                    <Icon name="chevron-right" :size="20" class="text-faint transition-transform group-hover:translate-x-1 group-hover:text-sea" />
                                </Link>
                            </li>
                        </ul>
                        <EmptyState v-else icon="check" title="Nothing Needs Attention" text="Every patient is logging and within limits." />
                        <Link v-if="attention.length > 4" :href="route('patients.index', { sort: 'score' })" class="mx-3 mt-1 flex items-center justify-center gap-2 rounded-[10px] py-2.5 text-[15.5px] font-semibold text-brand hover:bg-brand-50">
                            See all {{ attention.length }} patients <Icon name="arrow-right" :size="17" />
                        </Link>
                    </Deferred>
                </div>
            </section>
        </div>

        <!-- Row 3: leaderboard, latest meals, achievements -->
        <div class="mt-5 grid gap-5 lg:grid-cols-3 [&>*]:min-w-0">
            <section class="card rise [animation-delay:.36s]">
                <div class="card-head">
                    <div><h2 class="card-title">Top Performers</h2><p class="card-sub">Highest adherence scores</p></div>
                    <span class="grid size-10 place-items-center rounded-[12px] bg-[#FDF3DC] text-[#B7791F]"><Icon name="trophy" :size="20" /></span>
                </div>
                <div class="px-3 pb-3">
                    <Deferred data="overview">
                        <template #fallback><div class="px-3"><Skeleton :rows="5" /></div></template>
                        <ol class="stagger">
                            <li v-for="(p, i) in overview.leaderboard" :key="p.id">
                                <Link :href="route('patients.show', p.id)" class="flex items-center gap-3 rounded-[12px] px-3 py-2 transition-colors hover:bg-brand-50/70">
                                    <span :class="['num grid size-7 shrink-0 place-items-center rounded-full text-[14px] font-bold', ['bg-[#F6E7BF] text-[#8A6212]', 'bg-[#E7E9EE] text-[#4A5568]', 'bg-[#F1E0D2] text-[#8A5531]'][i] ?? 'bg-canvas-2 text-muted']">{{ i + 1 }}</span>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-[16px] font-semibold">{{ p.name }}</p>
                                        <p class="flex items-center gap-1.5 text-[14.5px] text-muted"><Icon name="flame" :size="15" class="text-[#E07A3F]" />{{ p.streak }}-day logging streak</p>
                                    </div>
                                    <ScoreRing :value="p.score" :size="46" :stroke="4.5" />
                                </Link>
                            </li>
                        </ol>
                    </Deferred>
                </div>
            </section>

            <section class="card rise [animation-delay:.44s]">
                <div class="card-head">
                    <div><h2 class="card-title">Latest Meals</h2><p class="card-sub">Most recent entries from the app</p></div>
                    <span class="relative flex size-2.5" title="Updates as patients log meals"><span class="absolute inline-flex size-full animate-ping rounded-full bg-sea opacity-60" /><span class="relative inline-flex size-2.5 rounded-full bg-sea" /></span>
                </div>
                <ul v-if="recentMeals.length" class="stagger px-3 pb-3">
                    <li v-for="m in recentMeals" :key="m.id">
                        <Link :href="route('patients.show', { patient: m.patient_id, tab: 'meals' })" class="flex items-center gap-3 rounded-[12px] px-3 py-2 transition-colors hover:bg-brand-50/70">
                            <span class="grid size-10 shrink-0 place-items-center rounded-[11px] text-ink/70" :style="{ background: MEALS[m.meal_type].tint + '45' }"><Icon :name="MEAL_ICON[m.meal_type]" :size="19" /></span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-[16px] font-semibold">{{ m.title }}</p>
                                <p class="truncate text-[14.5px] text-muted">{{ m.patient }} · <span class="num">{{ time(m.logged_at) }}</span></p>
                            </div>
                            <ZoneBadge :zone="m.zone" class="h-7 shrink-0 text-[13px]" />
                        </Link>
                    </li>
                </ul>
                <EmptyState v-else icon="utensils" title="No Meals Logged Yet" />
            </section>

            <section class="card rise [animation-delay:.52s]">
                <div class="card-head">
                    <div><h2 class="card-title">Recent Achievements</h2><p class="card-sub">Badges your patients earned</p></div>
                    <span class="grid size-10 place-items-center rounded-[12px] bg-brand-50 text-brand"><Icon name="award" :size="20" /></span>
                </div>
                <ul v-if="recentAchievements.length" class="stagger px-3 pb-3">
                    <li v-for="(a, i) in recentAchievements" :key="i">
                        <Link :href="route('patients.show', { patient: a.patient_id, tab: 'achievements' })" class="flex items-center gap-3 rounded-[12px] px-3 py-2 transition-colors hover:bg-brand-50/70">
                            <Medal :icon="a.icon" :color="a.color" :size="40" class="medal-float" />
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-[16px] font-semibold">{{ a.name }}</p>
                                <p class="truncate text-[14.5px] text-muted">{{ a.patient }} · {{ ago(a.awarded_at) }}<span v-if="a.type === 'custom'" class="font-semibold text-brand"> · from you</span></p>
                            </div>
                        </Link>
                    </li>
                </ul>
                <EmptyState v-else icon="award" title="No Achievements Yet" />
            </section>
        </div>
    </AppLayout>
</template>
