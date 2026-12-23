<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import StatCard from '@/Components/StatCard.vue';
import Chart from '@/Components/Chart.vue';
import Icon from '@/Components/Icon.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { useT } from '@/lib/i18n';

const props = defineProps({ restaurant: Object, stats: Object, scansPerDay: Array, topDishes: Array, issues: Array, issuesCount: Number });
const { t, locale } = useT();

const scansChart = computed(() => ({
    labels: props.scansPerDay.map((d) => new Date(d.date).toLocaleDateString(locale.value === 'tr' ? 'tr-TR' : 'en-GB', { day: 'numeric', month: 'short' })),
    datasets: [{ data: props.scansPerDay.map((d) => d.count), backgroundColor: props.scansPerDay.map((_, i) => (i === props.scansPerDay.length - 1 ? '#166534' : '#CFE6D5')), borderRadius: 6, maxBarThickness: 26 }],
}));
const topMax = computed(() => Math.max(1, ...props.topDishes.map((d) => d.count)));
</script>

<template>
    <AppLayout :title="t('dash.title')" :crumbs="[{ label: restaurant.name }, { label: t('dash.title') }]">
        <template #actions>
            <a v-if="restaurant.published && restaurant.menu_url" :href="restaurant.menu_url" target="_blank" class="btn-secondary"><Icon name="eye" :size="18" />{{ t('nav.open_menu') }}</a>
            <Link :href="route('restaurant.items.create')" class="btn-primary"><Icon name="plus" :size="19" />{{ t('dash.add_dish') }}</Link>
        </template>

        <div class="mb-6">
            <h1 class="text-[30px] font-semibold tracking-[-0.03em]">{{ restaurant.name }}</h1>
            <p class="mt-1 text-[16.5px] text-muted">{{ t('dash.subtitle') }}</p>
        </div>

        <div v-if="restaurant.plan_expired" class="mb-4 flex items-start gap-3 rounded-[14px] border border-zr/30 bg-zr-50 p-4 text-[16px] text-zr">
            <Icon name="alert" :size="20" class="mt-0.5" />{{ t('dash.plan_expired') }}
        </div>
        <div v-else-if="!restaurant.declared" class="mb-4 flex flex-wrap items-center gap-4 rounded-[14px] border border-zy/30 bg-zy-50 p-4">
            <span class="grid size-10 place-items-center rounded-full bg-surface text-zy"><Icon name="shield" :size="20" /></span>
            <div class="min-w-0 flex-1">
                <p class="text-[17px] font-semibold text-ink">{{ t('dash.declaration_title') }}</p>
                <p class="text-[15.5px] text-ink-2">{{ t('dash.declaration_text') }}</p>
            </div>
            <Link :href="route('restaurant.settings') + '#declaration'" class="btn-primary">{{ t('dash.declaration_cta') }}</Link>
        </div>
        <div v-else-if="restaurant.published" class="mb-4 flex items-center gap-2 text-[16px] font-semibold text-zg">
            <span class="dot pulse-ring bg-zg" />{{ t('dash.live') }}
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatCard :label="t('dash.dishes')" :value="stats.dishes" icon="utensils" tone="brand" :note="t('dash.dishes_note', { n: stats.available })" />
            <StatCard :label="t('dash.quality')" :value="stats.quality_pct" unit="%" icon="shield" tone="teal" :note="t('dash.quality_note')" />
            <StatCard :label="t('dash.scans')" :value="stats.scans_7d" icon="qr" tone="amber" :note="t('dash.scans_note', { n: stats.scans_30d, w: stats.scans_web_30d, a: stats.scans_app_30d })" />
            <StatCard :label="t('dash.meals')" :value="stats.meals_30d" icon="check" :note="t('dash.meals_note')" />
        </div>

        <div class="mt-4 grid gap-4 xl:grid-cols-3">
            <section class="card xl:col-span-2">
                <div class="card-head"><div><h2 class="card-title">{{ t('dash.scans_chart') }}</h2><p class="card-sub">{{ t('dash.scans_chart_sub') }}</p></div></div>
                <div class="px-5 pb-5"><Chart type="bar" :data="scansChart" :height="230" /></div>
            </section>

            <section class="card">
                <div class="card-head"><div><h2 class="card-title">{{ t('dash.top') }}</h2><p class="card-sub">{{ t('dash.top_sub') }}</p></div></div>
                <div class="space-y-3 px-5 pb-5">
                    <p v-if="!topDishes.length" class="py-6 text-center text-[16px] text-muted">{{ t('dash.top_empty') }}</p>
                    <div v-for="d in topDishes" :key="d.id">
                        <div class="flex justify-between gap-3 text-[16px]"><span class="truncate font-medium">{{ d.name }}</span><span class="num font-semibold">{{ d.count }}</span></div>
                        <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-canvas-2"><div class="grow-x h-full rounded-full bg-[image:var(--gradient-brand)]" :style="{ width: (d.count / topMax) * 100 + '%' }" /></div>
                    </div>
                </div>
            </section>
        </div>

        <section class="card mt-4 overflow-hidden">
            <div class="card-head"><div><h2 class="card-title">{{ t('dash.issues') }}</h2></div><span v-if="issuesCount" class="chip bg-zy-50 text-zy num">{{ issuesCount }}</span></div>
            <EmptyState v-if="!issues.length" icon="check" :title="t('dash.issues_empty')" />
            <ul v-else class="divide-y divide-line border-t border-line">
                <li v-for="i in issues" :key="i.id">
                    <Link :href="route('restaurant.items.edit', i.id)" class="flex items-center gap-3 px-6 py-3 hover:bg-canvas/60">
                        <span class="flex-1 font-medium">{{ i.name }}</span>
                        <span v-if="i.energy_deviation !== null" class="chip bg-zy-50 text-zy">{{ t('dash.issue_energy', { pct: Math.round(i.energy_deviation * 100) }) }}</span>
                        <span v-if="i.missing_english" class="chip-neutral">{{ t('dash.issue_english') }}</span>
                        <Icon name="chevron-right" :size="17" class="text-faint" />
                    </Link>
                </li>
                <li v-if="issuesCount > issues.length" class="px-6 py-3 text-[15.5px] text-muted">{{ t('dash.more_issues', { n: issuesCount - issues.length }) }}</li>
            </ul>
        </section>
    </AppLayout>
</template>
