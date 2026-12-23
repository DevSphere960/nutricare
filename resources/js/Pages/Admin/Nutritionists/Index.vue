<script setup>
import { onMounted, reactive, ref, watch } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Drawer from '@/Components/Drawer.vue';
import Field from '@/Components/Field.vue';
import Avatar from '@/Components/Avatar.vue';
import Icon from '@/Components/Icon.vue';
import Pagination from '@/Components/Pagination.vue';
import EmptyState from '@/Components/EmptyState.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import { ago } from '@/lib/format';

const props = defineProps({ nutritionists: Object, filters: Object, counts: Object });

const q = reactive({ search: props.filters.search ?? '', status: props.filters.status ?? '', sort: props.filters.sort ?? 'name' });
let t;
watch(q, () => {
    clearTimeout(t);
    t = setTimeout(() => router.get(route('admin.nutritionists.index'), Object.fromEntries(Object.entries(q).filter(([, v]) => v)), { preserveState: true, replace: true, preserveScroll: true }), 250);
});

const drawer = ref(false);
const editing = ref(null);
const blank = { name: '', email: '', phone: '', license_number: '', specialization: '', title: '', status: 'active' };
const form = useForm({ ...blank });

function openCreate() {
    editing.value = null;
    form.defaults({ ...blank }).reset();
    form.clearErrors();
    drawer.value = true;
}
function openEdit(n) {
    editing.value = n;
    form.defaults({ name: n.name, email: n.email, phone: n.phone ?? '', license_number: n.license_number ?? '', specialization: n.specialization ?? '', title: n.title ?? '', status: n.status === 'deleted' ? 'suspended' : n.status }).reset();
    form.clearErrors();
    drawer.value = true;
}
function save() {
    const opts = { preserveScroll: true, onSuccess: () => (drawer.value = false) };
    editing.value ? form.put(route('admin.nutritionists.update', editing.value.id), opts) : form.post(route('admin.nutritionists.store'), opts);
}

onMounted(() => new URLSearchParams(location.search).get('new') && openCreate());

const confirm = ref(null);
const busy = ref(false);
function runConfirm() {
    const c = confirm.value;
    busy.value = true;
    router[c.method](c.url, {}, { preserveScroll: true, onFinish: () => { busy.value = false; confirm.value = null; } });
}
const tabs = [
    { key: '', label: 'All', count: 'all' },
    { key: 'active', label: 'Active', count: 'active' },
    { key: 'suspended', label: 'Suspended', count: 'suspended' },
    { key: 'deleted', label: 'Archived', count: 'deleted' },
];
</script>

<template>
    <AppLayout title="Nutritionists" :crumbs="[{ label: 'Administration', href: route('admin.dashboard') }, { label: 'Nutritionists' }]">
        <template #actions>
            <button class="btn-primary" @click="openCreate"><Icon name="user-plus" :size="19" />Add nutritionist</button>
        </template>

        <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-[30px] font-semibold tracking-[-0.03em]">Nutritionists</h1>
                <p class="mt-1 text-[16.5px] text-muted">Create clinician accounts, manage access and review caseloads.</p>
            </div>
        </div>

        <div class="card overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-4 py-3">
                <div class="seg">
                    <button v-for="tab in tabs" :key="tab.key" :class="{ on: q.status === tab.key }" @click="q.status = tab.key">
                        {{ tab.label }} <span class="num ml-1 text-faint">{{ counts[tab.count] }}</span>
                    </button>
                </div>
                <div class="flex items-center gap-2">
                    <div class="relative">
                        <Icon name="search" :size="18" class="absolute left-4 top-1/2 -translate-y-1/2 text-faint" />
                        <input v-model="q.search" class="input h-11 w-72 pl-11" placeholder="Name, email, licence…" />
                    </div>
                    <select v-model="q.sort" class="input h-11 w-52">
                        <option value="name">Sort: Name</option>
                        <option value="patients">Sort: Caseload</option>
                        <option value="created">Sort: Newest</option>
                        <option value="last_login">Sort: Last sign-in</option>
                    </select>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table v-if="nutritionists.data.length" class="table">
                    <thead><tr><th>Nutritionist</th><th>Licence</th><th>Specialization</th><th class="text-right">Patients</th><th>Status</th><th>Last sign-in</th><th class="w-0"></th></tr></thead>
                    <tbody>
                        <tr v-for="n in nutritionists.data" :key="n.id">
                            <td>
                                <Link :href="route('admin.nutritionists.show', n.id)" class="flex items-center gap-3">
                                    <Avatar :name="n.name" :src="n.avatar_url" :size="32" />
                                    <div class="min-w-0">
                                        <p class="font-semibold hover:underline">{{ n.name }}</p>
                                        <p class="truncate text-[15.5px] text-muted">{{ n.email }}</p>
                                    </div>
                                </Link>
                            </td>
                            <td class="num text-[16px] text-ink-2">{{ n.license_number }}</td>
                            <td class="max-w-[220px] truncate text-ink-2">{{ n.specialization }}</td>
                            <td class="num text-right font-semibold">{{ n.patients_count }}</td>
                            <td>
                                <span v-if="n.status === 'active'" class="chip bg-zg-50 text-zg"><span class="dot bg-zg" />Active</span>
                                <span v-else-if="n.status === 'suspended'" class="chip bg-zy-50 text-zy"><span class="dot bg-zy" />Suspended</span>
                                <span v-else class="chip-neutral">Archived</span>
                                <span v-if="n.must_change_password && n.status !== 'deleted'" class="chip-neutral ml-1" title="Has not replaced the temporary password yet">Invite pending</span>
                            </td>
                            <td class="text-[16px] text-muted">{{ n.last_login_at ? ago(n.last_login_at) : 'Never' }}</td>
                            <td>
                                <div class="flex justify-end gap-1">
                                    <template v-if="n.status !== 'deleted'">
                                        <button class="btn-ghost btn-sm" @click="openEdit(n)"><Icon name="edit" :size="17" />Edit</button>
                                        <button class="btn-ghost btn-sm" @click="confirm = { method: 'patch', url: route('admin.nutritionists.status', n.id), title: n.status === 'active' ? 'Suspend ' + n.name + '?' : 'Re-activate ' + n.name + '?', message: n.status === 'active' ? 'They are signed out immediately, and their patients lose app access until the account is re-activated.' : 'They can sign in again and their patients regain app access.', label: n.status === 'active' ? 'Suspend' : 'Re-activate', danger: n.status === 'active' }">
                                            <Icon :name="n.status === 'active' ? 'pause' : 'play'" :size="15" />{{ n.status === 'active' ? 'Suspend' : 'Activate' }}
                                        </button>
                                    </template>
                                    <button v-else class="btn-secondary btn-sm" @click="confirm = { method: 'post', url: route('admin.nutritionists.restore', n.id), title: 'Restore ' + n.name + '?', message: 'The account is restored and re-activated.', label: 'Restore' }"><Icon name="refresh" :size="15" />Restore</button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <EmptyState v-else icon="stethoscope" title="No Nutritionists Found" text="Try a different search or filter, or add the first clinician.">
                    <button class="btn-secondary" @click="openCreate"><Icon name="plus" :size="18" />Add nutritionist</button>
                </EmptyState>
            </div>
            <Pagination :meta="nutritionists" />
        </div>

        <Drawer :show="drawer" :title="editing ? 'Edit Nutritionist' : 'Add Nutritionist'" :subtitle="editing ? editing.email : 'A temporary password is generated and emailed. They must change it at first sign-in.'" @close="drawer = false">
            <form id="nform" class="space-y-4" @submit.prevent="save">
                <Field label="Full name" :error="form.errors.name"><input v-model="form.name" class="input" placeholder="Dr. Ayla Kurt" /></Field>
                <Field label="Email" :error="form.errors.email"><input v-model="form.email" type="email" class="input" placeholder="name@clinic.com" /></Field>
                <div class="grid grid-cols-2 gap-3">
                    <Field label="Licence / registration no." :error="form.errors.license_number"><input v-model="form.license_number" class="input num" placeholder="TR-DYT-…" /></Field>
                    <Field label="Phone" optional :error="form.errors.phone"><input v-model="form.phone" class="input" placeholder="+90 …" /></Field>
                </div>
                <Field label="Specialization" :error="form.errors.specialization"><input v-model="form.specialization" class="input" placeholder="Clinical nutrition, diabetes…" /></Field>
                <Field label="Professional title" optional :error="form.errors.title"><input v-model="form.title" class="input" placeholder="Registered Dietitian, MSc" /></Field>
                <Field label="Account status" :error="form.errors.status">
                    <div class="seg w-full">
                        <button type="button" class="flex-1" :class="{ on: form.status === 'active' }" @click="form.status = 'active'">Active</button>
                        <button type="button" class="flex-1" :class="{ on: form.status === 'suspended' }" @click="form.status = 'suspended'">Suspended</button>
                    </div>
                </Field>
                <div v-if="!editing" class="flex gap-3 rounded-[10px] border border-line bg-canvas p-3.5 text-[16px] text-ink-2">
                    <Icon name="mail" :size="19" class="mt-0.5 text-brand" />
                    <p>An onboarding email with sign-in details is queued as soon as you save.</p>
                </div>
                <div v-else class="flex items-center justify-between gap-3 rounded-[10px] border border-line bg-canvas p-3.5 text-[16px]">
                    <span class="text-ink-2">Lost their password? Send new temporary credentials.</span>
                    <button type="button" class="btn-secondary btn-sm" @click="router.post(route('admin.nutritionists.credentials', editing.id), {}, { preserveScroll: true })">Resend</button>
                </div>
            </form>
            <template #footer>
                <button class="btn-secondary" @click="drawer = false">Cancel</button>
                <button form="nform" class="btn-primary" :disabled="form.processing">{{ editing ? 'Save changes' : 'Create & send invite' }}</button>
            </template>
        </Drawer>

        <ConfirmDialog :show="!!confirm" :title="confirm?.title" :message="confirm?.message" :confirm-label="confirm?.label" :danger="confirm?.danger" :busy="busy" @close="confirm = null" @confirm="runConfirm" />
    </AppLayout>
</template>
