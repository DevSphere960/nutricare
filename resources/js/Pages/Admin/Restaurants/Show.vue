<script setup>
import { computed, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Avatar from '@/Components/Avatar.vue';
import Icon from '@/Components/Icon.vue';
import Chart from '@/Components/Chart.vue';
import StatCard from '@/Components/StatCard.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import EmptyState from '@/Components/EmptyState.vue';
import NutritionLabel from '@/Components/NutritionLabel.vue';
import { ago, date, weekday } from '@/lib/format';
import { money } from '@/lib/nutrition';

const props = defineProps({ restaurant: Object, stats: Object, scansPerDay: Array, qrCodes: Array, menu: Object, allergenNames: Object, catalogue: Array });
const r = props.restaurant;

const confirmArchive = ref(false);
const busy = ref(false);
const archive = () => {
    busy.value = true;
    router.delete(route('admin.restaurants.destroy', r.id), { onFinish: () => (busy.value = false) });
};

const mains = computed(() => props.menu.categories.filter((c) => !c.parent_id));
const childrenOf = (id) => props.menu.categories.filter((c) => c.parent_id === id);
const itemsOf = (id) => props.menu.items.filter((i) => i.category_id === id);
const open = ref(null);

const scansChart = computed(() => ({
    labels: props.scansPerDay.map((d) => weekday(d.date).slice(0, 2) + ' ' + new Date(d.date).getDate()),
    datasets: [{ data: props.scansPerDay.map((d) => d.count), backgroundColor: '#CFE6D5', hoverBackgroundColor: '#166534', borderRadius: 6, maxBarThickness: 22 }],
}));
</script>

<template>
    <AppLayout :title="r.name" :crumbs="[{ label: 'Administration', href: route('admin.dashboard') }, { label: 'Restaurants', href: route('admin.restaurants.index') }, { label: r.name }]">
        <template #actions>
            <template v-if="r.status !== 'deleted'">
                <a v-if="r.published && qrCodes.length" :href="qrCodes[0].url" target="_blank" class="btn-secondary"><Icon name="eye" :size="17" />View menu</a>
                <button class="btn-secondary" @click="router.patch(route('admin.restaurants.status', r.id), {}, { preserveScroll: true })">
                    <Icon :name="r.status === 'active' ? 'pause' : 'play'" :size="17" />{{ r.status === 'active' ? 'Suspend' : 'Re-activate' }}
                </button>
                <button class="btn-danger" @click="confirmArchive = true"><Icon name="trash" :size="17" />Archive</button>
            </template>
            <button v-else class="btn-primary" @click="router.post(route('admin.restaurants.restore', r.id))"><Icon name="refresh" :size="17" />Restore</button>
        </template>

        <div class="grid gap-4 lg:grid-cols-[340px_1fr]">
            <aside class="card card-pad h-fit">
                <Avatar :name="r.name" :src="r.logo_url" :size="64" />
                <h1 class="mt-4 text-[23px] font-semibold tracking-[-0.02em]">{{ r.name }}</h1>
                <p class="text-[16px] text-muted">{{ [r.cuisine, r.city].filter(Boolean).join(' · ') || '—' }}</p>
                <div class="mt-3 flex flex-wrap gap-1.5">
                    <span v-if="r.status === 'deleted'" class="chip-neutral">Archived</span>
                    <span v-else-if="r.status === 'suspended'" class="chip bg-zy-50 text-zy"><span class="dot bg-zy" />Suspended</span>
                    <span v-else-if="r.published" class="chip bg-zg-50 text-zg"><span class="dot bg-zg" />Menu live</span>
                    <span v-else class="chip-neutral">Menu offline</span>
                    <span v-if="r.must_change_password" class="chip-neutral">Invite pending</span>
                </div>
                <dl class="mt-6 space-y-3 border-t border-line pt-5 text-[16px]">
                    <div class="flex justify-between gap-3"><dt class="text-muted">Contact</dt><dd class="text-right font-medium">{{ r.contact_name }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Login</dt><dd class="truncate font-medium">{{ r.email }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Phone</dt><dd class="font-medium">{{ r.phone || '—' }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Address</dt><dd class="text-right font-medium">{{ r.address || '—' }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Language</dt><dd class="font-medium uppercase">{{ r.default_locale }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Plan</dt><dd class="text-right font-medium">{{ r.plan || '—' }}<span v-if="r.plan_ends_at" :class="['block text-[14.5px]', r.plan_expired ? 'text-zr' : 'text-muted']">until {{ date(r.plan_ends_at) }}</span></dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Data declaration</dt><dd class="text-right font-medium">{{ r.declaration_accepted_at ? date(r.declaration_accepted_at) : 'Not accepted' }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Last sign-in</dt><dd class="font-medium">{{ r.last_login_at ? ago(r.last_login_at) : 'Never' }}</dd></div>
                </dl>
                <p class="mt-5 rounded-[10px] border border-line bg-canvas p-3 text-[15px] leading-snug text-muted">
                    The restaurant enters and is responsible for its menu, prices and nutrition data. NutriCare only runs automatic consistency checks.
                </p>
            </aside>

            <div class="space-y-4">
                <div class="grid gap-4 sm:grid-cols-2 2xl:grid-cols-4">
                    <StatCard label="Dishes" :value="stats.dishes" icon="utensils" tone="brand" :note="`${stats.available} on the menu · ${stats.categories} categories`" />
                    <StatCard label="Data quality" :value="stats.quality_pct" unit="%" icon="shield" tone="teal" :note="`${stats.energy_warnings} energy warnings · ${stats.missing_english} without English`" />
                    <StatCard label="QR scans (30 days)" :value="stats.scans_30d" icon="qr" tone="amber" :note="`web ${stats.scans_web_30d} · app ${stats.scans_app_30d}`" />
                    <StatCard label="Meals logged (30 days)" :value="stats.meals_30d" icon="check" :note="'by NutriCare patients'" />
                </div>

                <section class="card">
                    <div class="card-head"><div><h2 class="card-title">QR Scans per Day</h2><p class="card-sub">Last 14 days</p></div></div>
                    <div class="px-5 pb-5"><Chart type="bar" :data="scansChart" :height="190" /></div>
                </section>

                <section class="card overflow-hidden">
                    <div class="card-head"><div><h2 class="card-title">QR Codes</h2><p class="card-sub">Managed by the restaurant</p></div></div>
                    <table class="table">
                        <thead><tr><th>Label</th><th>Link</th><th class="text-right">Scans</th><th>Last scan</th></tr></thead>
                        <tbody>
                            <tr v-for="c in qrCodes" :key="c.id">
                                <td class="font-semibold">{{ c.label }} <span v-if="!c.is_active" class="chip-neutral ml-1">Inactive</span></td>
                                <td class="max-w-[320px] truncate text-[15px] text-muted"><a :href="c.url" target="_blank" class="hover:underline">{{ c.url }}</a></td>
                                <td class="num text-right">{{ c.scans_count }}</td>
                                <td class="text-[16px] text-muted">{{ c.last_scanned_at ? ago(c.last_scanned_at) : 'Never' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </section>

                <section class="card overflow-hidden">
                    <div class="card-head"><div><h2 class="card-title">Menu</h2><p class="card-sub">Read-only. Click a dish to see its label.</p></div></div>
                    <EmptyState v-if="!menu.categories.length" icon="utensils" title="No Menu Yet" text="The restaurant has not added categories or dishes." />
                    <div v-for="main in mains" :key="main.id" class="border-t border-line">
                        <p class="bg-canvas px-5 py-2 text-[16px] font-bold">{{ main.name }} <span v-if="!main.is_active" class="chip-neutral ml-1">Inactive</span></p>
                        <template v-for="group in [main, ...childrenOf(main.id)]" :key="group.id">
                            <p v-if="group.parent_id" class="px-5 pb-1 pt-3 text-[15px] font-semibold text-muted">{{ group.name }}</p>
                            <div v-for="i in itemsOf(group.id)" :key="i.id" class="border-t border-line-2">
                                <button class="flex w-full items-center gap-3 px-5 py-2.5 text-left hover:bg-canvas/60" @click="open = open === i.id ? null : i.id">
                                    <span :class="['flex-1 font-medium', !i.is_available && 'text-muted line-through']">{{ i.name }}</span>
                                    <span v-if="i.energy_warning" class="chip bg-zy-50 text-zy">Energy check</span>
                                    <span v-if="!i.has_english" class="chip-neutral">EN missing</span>
                                    <span class="num text-[15.5px] text-muted">{{ i.energy_kcal }} kcal</span>
                                    <span class="num w-24 text-right text-[15.5px]">{{ money(i.price, 'TRY', 'en') }}</span>
                                    <Icon name="chevron-down" :size="17" :class="['text-faint transition-transform', open === i.id && 'rotate-180']" />
                                </button>
                                <div v-if="open === i.id" class="grid gap-4 px-5 pb-4 lg:grid-cols-[1fr_260px]">
                                    <NutritionLabel :nutrition="i.nutrition" :catalogue="catalogue" locale="en" compact />
                                    <div class="space-y-2 text-[15.5px]">
                                        <p class="eyebrow">Allergens</p>
                                        <p>{{ i.allergens.length ? i.allergens.map((a) => allergenNames[a]).join(', ') : 'None of the 14' }}</p>
                                        <p class="eyebrow pt-2">Data source</p>
                                        <p class="capitalize">{{ i.source.replace('_', ' ') }}</p>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </section>
            </div>
        </div>

        <ConfirmDialog :show="confirmArchive" :title="`Archive ${r.name}?`" message="The restaurant and its login are suspended and archived (soft delete). The menu goes offline; logged meals keep their data. It can be restored later." confirm-label="Archive" danger :busy="busy" @close="confirmArchive = false" @confirm="archive" />
    </AppLayout>
</template>
