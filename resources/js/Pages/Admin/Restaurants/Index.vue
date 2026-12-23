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
import { ago, date } from '@/lib/format';

const props = defineProps({ restaurants: Object, filters: Object, counts: Object });

const q = reactive({ search: props.filters.search ?? '', status: props.filters.status ?? '' });
let timer;
watch(q, () => {
    clearTimeout(timer);
    timer = setTimeout(() => router.get(route('admin.restaurants.index'), Object.fromEntries(Object.entries(q).filter(([, v]) => v)), { preserveState: true, replace: true, preserveScroll: true }), 250);
});

const drawer = ref(false);
const editing = ref(null);
const blank = { name: '', cuisine: '', city: '', address: '', phone: '', contact_name: '', email: '', default_locale: 'tr', plan: '', plan_ends_at: '', status: 'active' };
const form = useForm({ ...blank });

function openCreate() {
    editing.value = null;
    form.defaults({ ...blank }).reset();
    form.clearErrors();
    drawer.value = true;
}
function openEdit(r) {
    editing.value = r;
    form.defaults({
        name: r.name, cuisine: r.cuisine ?? '', city: r.city ?? '', address: r.address ?? '', phone: r.phone ?? '', contact_name: r.contact_name ?? '', email: r.email ?? '',
        default_locale: r.default_locale, plan: r.plan ?? '', plan_ends_at: r.plan_ends_at ?? '', status: r.status === 'deleted' ? 'suspended' : r.status,
    }).reset();
    form.clearErrors();
    drawer.value = true;
}
function save() {
    const opts = { preserveScroll: true, onSuccess: () => (drawer.value = false) };
    editing.value ? form.put(route('admin.restaurants.update', editing.value.id), opts) : form.post(route('admin.restaurants.store'), opts);
}
onMounted(() => new URLSearchParams(location.search).get('new') && openCreate());

const confirm = ref(null);
const busy = ref(false);
function runConfirm() {
    busy.value = true;
    router[confirm.value.method](confirm.value.url, {}, { preserveScroll: true, onFinish: () => { busy.value = false; confirm.value = null; } });
}
const tabs = [
    { key: '', label: 'All', count: 'all' },
    { key: 'active', label: 'Active', count: 'active' },
    { key: 'suspended', label: 'Suspended', count: 'suspended' },
    { key: 'deleted', label: 'Archived', count: 'deleted' },
];
</script>

<template>
    <AppLayout title="Restaurants" :crumbs="[{ label: 'Administration', href: route('admin.dashboard') }, { label: 'Restaurants' }]">
        <template #actions>
            <button class="btn-primary" @click="openCreate"><Icon name="plus" :size="19" />Add restaurant</button>
        </template>

        <div class="mb-6">
            <h1 class="text-[30px] font-semibold tracking-[-0.03em]">Restaurants</h1>
            <p class="mt-1 text-[16.5px] text-muted">List restaurants for the QR menu. Each restaurant gets one login and enters its own menu and nutrition data.</p>
        </div>

        <div class="card overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-4 py-3">
                <div class="seg">
                    <button v-for="tab in tabs" :key="tab.key" :class="{ on: q.status === tab.key }" @click="q.status = tab.key">
                        {{ tab.label }} <span class="num ml-1 text-faint">{{ counts[tab.count] }}</span>
                    </button>
                </div>
                <div class="relative">
                    <Icon name="search" :size="18" class="absolute left-4 top-1/2 -translate-y-1/2 text-faint" />
                    <input v-model="q.search" class="input h-11 w-72 pl-11" placeholder="Name, city, cuisine, email…" />
                </div>
            </div>

            <div class="overflow-x-auto">
                <table v-if="restaurants.data.length" class="table">
                    <thead><tr><th>Restaurant</th><th>City</th><th class="text-right">Dishes</th><th class="text-right">Scans (30 d)</th><th>Menu</th><th>Plan</th><th>Last sign-in</th><th class="w-0"></th></tr></thead>
                    <tbody>
                        <tr v-for="r in restaurants.data" :key="r.id">
                            <td>
                                <Link :href="route('admin.restaurants.show', r.id)" class="flex items-center gap-3">
                                    <Avatar :name="r.name" :size="32" />
                                    <div class="min-w-0">
                                        <p class="font-semibold hover:underline">{{ r.name }}</p>
                                        <p class="truncate text-[15.5px] text-muted">{{ r.email }}</p>
                                    </div>
                                </Link>
                            </td>
                            <td class="text-ink-2">{{ r.city || '—' }}</td>
                            <td class="num text-right font-semibold">{{ r.items_count }}</td>
                            <td class="num text-right">{{ r.scans_30d }}</td>
                            <td>
                                <span v-if="r.status === 'deleted'" class="chip-neutral">Archived</span>
                                <span v-else-if="r.status === 'suspended'" class="chip bg-zy-50 text-zy"><span class="dot bg-zy" />Suspended</span>
                                <span v-else-if="r.published" class="chip bg-zg-50 text-zg"><span class="dot bg-zg" />Live</span>
                                <span v-else-if="r.plan_expired" class="chip bg-zr-50 text-zr">Plan ended</span>
                                <span v-else class="chip-neutral" title="The restaurant has not accepted the data declaration yet">Not declared</span>
                                <span v-if="r.must_change_password && r.status !== 'deleted'" class="chip-neutral ml-1">Invite pending</span>
                            </td>
                            <td class="text-[16px] text-ink-2">{{ r.plan || '—' }}<span v-if="r.plan_ends_at" class="block text-[14.5px] text-muted">until {{ date(r.plan_ends_at) }}</span></td>
                            <td class="text-[16px] text-muted">{{ r.last_login_at ? ago(r.last_login_at) : 'Never' }}</td>
                            <td>
                                <div class="flex justify-end gap-1">
                                    <template v-if="r.status !== 'deleted'">
                                        <button class="btn-ghost btn-sm" @click="openEdit(r)"><Icon name="edit" :size="17" />Edit</button>
                                        <button class="btn-ghost btn-sm" @click="confirm = { method: 'patch', url: route('admin.restaurants.status', r.id), title: (r.status === 'active' ? 'Suspend ' : 'Re-activate ') + r.name + '?', message: r.status === 'active' ? 'The restaurant is signed out and its QR menu goes offline until re-activation.' : 'The restaurant can sign in again and its menu goes live (if the data declaration is accepted).', label: r.status === 'active' ? 'Suspend' : 'Re-activate', danger: r.status === 'active' }">
                                            <Icon :name="r.status === 'active' ? 'pause' : 'play'" :size="15" />{{ r.status === 'active' ? 'Suspend' : 'Activate' }}
                                        </button>
                                    </template>
                                    <button v-else class="btn-secondary btn-sm" @click="confirm = { method: 'post', url: route('admin.restaurants.restore', r.id), title: 'Restore ' + r.name + '?', message: 'The restaurant and its login are restored and re-activated.', label: 'Restore' }"><Icon name="refresh" :size="15" />Restore</button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <EmptyState v-else icon="utensils" title="No Restaurants Found" text="Try a different search or filter, or list the first restaurant.">
                    <button class="btn-secondary" @click="openCreate"><Icon name="plus" :size="18" />Add restaurant</button>
                </EmptyState>
            </div>
            <Pagination :meta="restaurants" />
        </div>

        <Drawer :show="drawer" :title="editing ? 'Edit Restaurant' : 'Add Restaurant'" :subtitle="editing ? editing.email : 'Creates the restaurant, its single login and a first QR code. Sign-in details are emailed in Turkish and English.'" @close="drawer = false">
            <form id="rform" class="space-y-4" @submit.prevent="save">
                <Field label="Restaurant name" required :error="form.errors.name"><input v-model="form.name" class="input" placeholder="Köşe Lokantası" /></Field>
                <div class="grid grid-cols-2 gap-3">
                    <Field label="Cuisine" optional :error="form.errors.cuisine"><input v-model="form.cuisine" class="input" placeholder="Turkish, grill…" /></Field>
                    <Field label="City" optional :error="form.errors.city"><input v-model="form.city" class="input" placeholder="İstanbul" /></Field>
                </div>
                <Field label="Address" optional :error="form.errors.address"><input v-model="form.address" class="input" /></Field>

                <div class="border-t border-line pt-4">
                    <p class="eyebrow mb-3">Login (one per restaurant)</p>
                    <div class="space-y-4">
                        <Field label="Contact person" required :error="form.errors.contact_name"><input v-model="form.contact_name" class="input" placeholder="Mehmet Yılmaz" /></Field>
                        <div class="grid grid-cols-2 gap-3">
                            <Field label="Email" required :error="form.errors.email"><input v-model="form.email" type="email" class="input" placeholder="info@restaurant.com" /></Field>
                            <Field label="Phone" optional :error="form.errors.phone"><input v-model="form.phone" class="input" placeholder="+90 …" /></Field>
                        </div>
                        <Field label="Dashboard and default menu language" :error="form.errors.default_locale">
                            <div class="seg w-full">
                                <button type="button" class="flex-1" :class="{ on: form.default_locale === 'tr' }" @click="form.default_locale = 'tr'">Türkçe</button>
                                <button type="button" class="flex-1" :class="{ on: form.default_locale === 'en' }" @click="form.default_locale = 'en'">English</button>
                            </div>
                        </Field>
                    </div>
                </div>

                <div class="border-t border-line pt-4">
                    <p class="eyebrow mb-3">Subscription</p>
                    <div class="grid grid-cols-2 gap-3">
                        <Field label="Plan" optional :error="form.errors.plan"><input v-model="form.plan" class="input" placeholder="Annual" /></Field>
                        <Field label="Valid until" optional hint="The menu goes offline after this date." :error="form.errors.plan_ends_at"><input v-model="form.plan_ends_at" type="date" class="input num" /></Field>
                    </div>
                </div>

                <Field label="Account status" :error="form.errors.status">
                    <div class="seg w-full">
                        <button type="button" class="flex-1" :class="{ on: form.status === 'active' }" @click="form.status = 'active'">Active</button>
                        <button type="button" class="flex-1" :class="{ on: form.status === 'suspended' }" @click="form.status = 'suspended'">Suspended</button>
                    </div>
                </Field>
                <div v-if="editing" class="flex items-center justify-between gap-3 rounded-[10px] border border-line bg-canvas p-3.5 text-[16px]">
                    <span class="text-ink-2">Lost their password? Send new temporary credentials.</span>
                    <button type="button" class="btn-secondary btn-sm" @click="router.post(route('admin.restaurants.credentials', editing.id), {}, { preserveScroll: true })">Resend</button>
                </div>
            </form>
            <template #footer>
                <button class="btn-secondary" @click="drawer = false">Cancel</button>
                <button form="rform" class="btn-primary" :disabled="form.processing">{{ editing ? 'Save changes' : 'Create & send invite' }}</button>
            </template>
        </Drawer>

        <ConfirmDialog :show="!!confirm" :title="confirm?.title" :message="confirm?.message" :confirm-label="confirm?.label" :danger="confirm?.danger" :busy="busy" @close="confirm = null" @confirm="runConfirm" />
    </AppLayout>
</template>
