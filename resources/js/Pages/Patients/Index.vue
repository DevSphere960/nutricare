<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Drawer from '@/Components/Drawer.vue';
import PatientFormFields from '@/Components/Form/PatientFormFields.vue';
import Avatar from '@/Components/Avatar.vue';
import Icon from '@/Components/Icon.vue';
import ScoreRing from '@/Components/ScoreRing.vue';
import BandBadge from '@/Components/BandBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { ago, BANDS, num } from '@/lib/format';

const props = defineProps({ patients: Array, filters: Object, bandCounts: Object });

const q = reactive({ search: props.filters.search ?? '', band: props.filters.band ?? '', sort: props.filters.sort ?? 'name' });
let t;
watch(q, () => {
    clearTimeout(t);
    t = setTimeout(() => router.get(route('patients.index'), Object.fromEntries(Object.entries(q).filter(([, v]) => v)), { preserveState: true, replace: true }), 250);
});

const bands = [
    { key: '', label: 'All patients' },
    ...['excellent', 'on_track', 'needs_attention', 'at_risk'].map((k) => ({ key: k, label: BANDS[k].label, dot: BANDS[k].dot })),
];
const count = (k) => props.bandCounts?.[k || 'all'] ?? 0;
const hasFilters = computed(() => q.search || q.band);
const clearAll = () => Object.assign(q, { search: '', band: '' });

const drawer = ref(false);
const form = useForm({
    name: '', email: '', phone: '', age: '', gender: 'female', height_cm: '', current_weight_kg: '', target_weight_kg: '',
    activity_level: 'light', allergies: '', dietary_notes: '',
});
const submit = () => form.post(route('patients.store'), { onSuccess: () => { drawer.value = false; form.reset(); } });

onMounted(() => new URLSearchParams(location.search).get('new') && (drawer.value = true));

const progress = (p) => {
    const total = p.starting_weight_kg - p.target_weight_kg;
    if (!total) return 100;
    return Math.max(0, Math.min(100, Math.round(((p.starting_weight_kg - p.current_weight_kg) / total) * 100)));
};
</script>

<template>
    <AppLayout title="Patients" :crumbs="[{ label: 'Clinic', href: route('dashboard') }, { label: 'Patients' }]">
        <template #actions>
            <button class="btn-primary" @click="drawer = true"><Icon name="user-plus" :size="18" />Register patient</button>
        </template>

        <div class="mb-6">
            <h1 class="text-[30px] font-semibold tracking-[-0.03em]">Patients</h1>
            <p class="mt-1 text-[16.5px] text-muted">{{ patients.length }} patients · adherence index from the last 14 days</p>
        </div>

        <div class="card overflow-hidden">
            <div class="space-y-4 border-b border-line bg-[linear-gradient(180deg,#FBFDFB,#F6FAF7)] p-5 sm:p-6">
                <div class="flex flex-wrap items-center gap-3">
                    <div class="relative min-w-[260px] flex-1">
                        <Icon name="search" :size="20" class="absolute left-4 top-1/2 -translate-y-1/2 text-muted" />
                        <input v-model="q.search" type="search" class="input h-13 pl-12 text-[17.5px]" placeholder="Search by patient name or e-mail" />
                    </div>
                    <label class="flex items-center gap-3">
                        <span class="text-[16px] font-semibold text-ink-2">Sort by</span>
                        <select v-model="q.sort" class="input h-13 w-60 text-[17px]">
                            <option value="name">Name (A to Z)</option>
                            <option value="score">Adherence (highest first)</option>
                            <option value="streak">Logging streak (longest first)</option>
                            <option value="last_meal">Last meal (most recent first)</option>
                        </select>
                    </label>
                </div>
                <div class="filter-row">
                    <span class="filter-label">Show</span>
                    <button v-for="b in bands" :key="b.key" type="button" :class="['pill', q.band === b.key && 'pill-on']" @click="q.band = b.key">
                        <span v-if="b.dot" :class="['size-2.5 rounded-full ring-2 ring-white/70', b.dot]" />{{ b.label }}<span class="pill-count">{{ count(b.key) }}</span>
                    </button>
                    <button v-if="hasFilters" type="button" class="btn-ghost ml-auto text-zr hover:bg-zr-50" @click="clearAll"><Icon name="x" :size="18" />Clear filters</button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table v-if="patients.length" class="table">
                    <thead>
                        <tr><th>Patient</th><th>Adherence</th><th>Streak</th><th>Green plates</th><th>Weight progress</th><th>Last meal</th><th class="text-right">Alerts</th></tr>
                    </thead>
                    <tbody>
                        <tr v-for="p in patients" :key="p.id" class="cursor-pointer" @click="router.visit(route('patients.show', p.id))">
                            <td>
                                <div class="flex items-center gap-3">
                                    <Avatar :name="p.name" :src="p.avatar_url" :size="34" />
                                    <div class="min-w-0">
                                        <p class="flex items-center gap-2 whitespace-nowrap font-semibold">{{ p.name }}
                                            <span v-if="p.status !== 'active'" class="chip h-5 bg-zy-50 text-[14px] text-zy">Suspended</span>
                                            <span v-else-if="p.must_change_password" class="chip-neutral h-5 text-[14px]" title="Has not signed in to the app yet">Invited</span>
                                        </p>
                                        <p class="whitespace-nowrap text-[15.5px] text-muted">{{ p.age }} years · {{ p.gender }}</p>
                                    </div>
                                </div>
                            </td>
                            <td><div class="flex items-center gap-2.5"><ScoreRing :value="p.score" :size="42" :stroke="4" /><BandBadge :band="p.band" /></div></td>
                            <td><span class="flex items-center gap-1.5"><Icon name="flame" :size="17" :class="p.streak ? 'text-[#E07A3F]' : 'text-faint'" /><span class="num font-semibold">{{ p.streak }}</span><span class="text-[15.5px] text-muted">days</span></span></td>
                            <td><span class="num font-semibold">{{ p.green_rate ?? '—' }}</span><span v-if="p.green_rate !== null" class="text-[15.5px] text-muted">%</span></td>
                            <td class="min-w-[150px]">
                                <div class="flex items-center justify-between text-[15px] text-muted"><span class="num">{{ num(p.current_weight_kg, 1) }} kg</span><span class="num">→ {{ num(p.target_weight_kg, 1) }}</span></div>
                                <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-canvas-2"><div class="h-full rounded-full bg-teal" :style="{ width: progress(p) + '%' }" /></div>
                            </td>
                            <td class="whitespace-nowrap text-[16px]" :class="!p.last_meal_at || Date.now() - new Date(p.last_meal_at) > 48 * 3600e3 ? 'font-semibold text-zr' : 'text-muted'">{{ p.last_meal_at ? ago(p.last_meal_at) : 'Never' }}</td>
                            <td class="text-right">
                                <span v-if="p.alerts" class="chip num bg-zr-50 text-zr">{{ p.alerts }}</span>
                                <span v-else class="text-faint">—</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <EmptyState v-else icon="users" title="No Patients Match" text="Register a patient to send them their app login.">
                    <button class="btn-secondary" @click="drawer = true"><Icon name="user-plus" :size="18" />Register patient</button>
                </EmptyState>
            </div>
        </div>

        <Drawer :show="drawer" title="Register a New Patient" subtitle="Fill in the four steps below. The patient receives an e-mail with their app login." width="max-w-[760px]" @close="drawer = false">
            <form id="pform" @submit.prevent="submit">
                <PatientFormFields :form="form" mode="create" />
                <div class="mt-5 rounded-[16px] border border-brand-100 bg-brand-50/70 p-5">
                    <p class="flex items-center gap-2 text-[17px] font-bold text-brand"><Icon name="sparkles" :size="20" />What Happens Next</p>
                    <ol class="mt-3 space-y-2.5 text-[15.5px] text-ink-2">
                        <li class="flex gap-3"><span class="num grid size-7 shrink-0 place-items-center rounded-full bg-white font-bold text-brand ring-1 ring-brand-100">1</span>A temporary password is e-mailed to the patient, with links to download the app.</li>
                        <li class="flex gap-3"><span class="num grid size-7 shrink-0 place-items-center rounded-full bg-white font-bold text-brand ring-1 ring-brand-100">2</span>Starter calorie and protein goals are calculated from the measurements and activity above.</li>
                        <li class="flex gap-3"><span class="num grid size-7 shrink-0 place-items-center rounded-full bg-white font-bold text-brand ring-1 ring-brand-100">3</span>You can review and change those goals at any time on the patient's Goals tab.</li>
                    </ol>
                </div>
            </form>
            <template #footer>
                <p v-if="Object.keys(form.errors).length" class="mr-auto flex items-center gap-2 text-[15px] font-semibold text-zr"><Icon name="alert" :size="18" />Please check the highlighted fields</p>
                <button class="btn-secondary" @click="drawer = false">Cancel</button>
                <button form="pform" class="btn-primary" :disabled="form.processing"><Icon name="mail" :size="18" />{{ form.processing ? 'Registering…' : 'Register and Send Login' }}</button>
            </template>
        </Drawer>
    </AppLayout>
</template>
