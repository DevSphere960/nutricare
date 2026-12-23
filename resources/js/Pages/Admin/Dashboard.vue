<script setup>
import { computed } from 'vue';
import { Deferred, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import StatCard from '@/Components/StatCard.vue';
import Chart from '@/Components/Chart.vue';
import Avatar from '@/Components/Avatar.vue';
import Icon from '@/Components/Icon.vue';
import Skeleton from '@/Components/Skeleton.vue';
import { ago, weekday, num } from '@/lib/format';

const props = defineProps({ kpis: Object, mealsPerDay: Array, zoneShare: Object, nutritionists: Array, health: Array });

const mealsChart = computed(() => ({
    labels: props.mealsPerDay.map((d) => weekday(d.date).slice(0, 2) + ' ' + new Date(d.date).getDate()),
    datasets: [{ data: props.mealsPerDay.map((d) => d.count), backgroundColor: props.mealsPerDay.map((_, i) => (i === props.mealsPerDay.length - 1 ? '#166534' : '#CFE6D5')), borderRadius: 6, maxBarThickness: 26 }],
}));

const zones = computed(() => {
    const t = (props.zoneShare.green ?? 0) + (props.zoneShare.yellow ?? 0) + (props.zoneShare.red ?? 0);
    return ['green', 'yellow', 'red'].map((z) => ({ z, n: props.zoneShare[z] ?? 0, p: t ? Math.round(((props.zoneShare[z] ?? 0) / t) * 100) : 0 }));
});
const zoneColor = { green: 'bg-zg', yellow: 'bg-zy', red: 'bg-zr' };
</script>

<template>
    <AppLayout title="Platform Overview" :crumbs="[{ label: 'Administration' }, { label: 'Overview' }]">
        <template #actions>
            <Link :href="route('admin.nutritionists.index', { new: 1 })" class="btn-primary"><Icon name="user-plus" :size="19" />Add nutritionist</Link>
        </template>

        <div class="mb-7">
            <h1 class="text-[30px] font-semibold tracking-[-0.03em]">Platform Overview</h1>
            <p class="mt-1 text-[16.5px] text-muted">Clinician accounts, patient activity and system health across NutriCare.</p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatCard label="Active nutritionists" :value="kpis.active_nutritionists" icon="stethoscope" tone="brand" :note="`${kpis.suspended_nutritionists} suspended`" />
            <StatCard label="Registered patients" :value="kpis.patients" icon="users" tone="teal" :note="`${kpis.active_patients} logged meals in the last 7 days`" />
            <StatCard label="Meals logged today" :value="kpis.meals_today" icon="utensils" tone="amber" :note="`${kpis.messages_today} chat messages today`" />
            <Deferred data="health">
                <template #fallback><div class="card card-pad"><Skeleton variant="stat" /></div></template>
                <StatCard label="System health" :value="health.filter((h) => h.ok).length + '/' + health.length" icon="pulse" :tone="health.every((h) => h.ok) ? 'brand' : 'amber'" :note="health.every((h) => h.ok) ? 'All checks passing' : health.filter((h) => !h.ok).map((h) => h.name).join(', ') + ' need attention'" />
            </Deferred>
        </div>

        <div class="mt-4 grid gap-4 xl:grid-cols-3">
            <section class="card xl:col-span-2">
                <div class="card-head">
                    <div><h2 class="card-title">Meals Logged per Day</h2><p class="card-sub">All patients, last 14 days</p></div>
                    <span class="num text-[15.5px] text-muted">{{ num(mealsPerDay.reduce((a, d) => a + d.count, 0)) }} total</span>
                </div>
                <div class="px-5 pb-5"><Chart type="bar" :data="mealsChart" :height="230" /></div>
            </section>

            <section class="card">
                <div class="card-head"><div><h2 class="card-title">Plate Zones This Week</h2><p class="card-sub">Share of all logged meals</p></div></div>
                <div class="px-5 pb-5">
                    <div class="flex h-2.5 overflow-hidden rounded-full bg-canvas-2">
                        <div v-for="z in zones" :key="z.z" :class="zoneColor[z.z]" :style="{ width: z.p + '%' }" />
                    </div>
                    <ul class="mt-5 space-y-3">
                        <li v-for="z in zones" :key="z.z" class="flex items-center justify-between text-[16px]">
                            <span class="flex items-center gap-2 capitalize"><span :class="['dot size-2', zoneColor[z.z]]" />{{ z.z }}</span>
                            <span><span class="num font-semibold">{{ z.p }}%</span><span class="num ml-2 text-muted">{{ z.n }}</span></span>
                        </li>
                    </ul>
                    <div class="mt-6 border-t border-line pt-4">
                        <h3 class="eyebrow mb-3">Health Checks</h3>
                        <Deferred data="health">
                            <template #fallback><div class="space-y-2.5"><div v-for="i in 5" :key="i" class="skeleton h-4" /></div></template>
                            <ul class="space-y-2.5">
                                <li v-for="h in health" :key="h.name" class="flex items-center justify-between gap-3 text-[16px]">
                                    <span class="flex items-center gap-2 font-medium"><span :class="['dot size-2', h.ok ? 'bg-zg' : 'bg-zy']" />{{ h.name }}</span>
                                    <span class="num truncate text-[15px] text-muted">{{ h.detail }}</span>
                                </li>
                            </ul>
                        </Deferred>
                    </div>
                </div>
            </section>
        </div>

        <section class="card mt-4 overflow-hidden">
            <div class="card-head">
                <div><h2 class="card-title">Nutritionists by Caseload</h2><p class="card-sub">Largest patient lists first</p></div>
                <Link :href="route('admin.nutritionists.index')" class="btn-ghost btn-sm">View all <Icon name="arrow-right" :size="17" /></Link>
            </div>
            <div class="overflow-x-auto">
                <table class="table">
                    <thead><tr><th>Nutritionist</th><th>Specialization</th><th class="text-right">Patients</th><th>Status</th><th>Last sign-in</th></tr></thead>
                    <tbody>
                        <tr v-for="n in nutritionists" :key="n.id" class="cursor-pointer" @click="router.visit(route('admin.nutritionists.show', n.id))">
                            <td><div class="flex items-center gap-3"><Avatar :name="n.name" :src="n.avatar_url" :size="30" /><div><p class="font-semibold">{{ n.name }}</p><p class="text-[15.5px] text-muted">{{ n.email }}</p></div></div></td>
                            <td class="text-ink-2">{{ n.nutritionist_profile?.specialization }}</td>
                            <td class="num text-right font-semibold">{{ n.patients_count }}</td>
                            <td><span :class="['chip', n.status === 'active' ? 'bg-zg-50 text-zg' : 'bg-zy-50 text-zy']"><span :class="['dot', n.status === 'active' ? 'bg-zg' : 'bg-zy']" />{{ n.status === 'active' ? 'Active' : 'Suspended' }}</span></td>
                            <td class="text-[16px] text-muted">{{ ago(n.last_login_at) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </AppLayout>
</template>
