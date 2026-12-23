<script setup>
import { ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Avatar from '@/Components/Avatar.vue';
import Icon from '@/Components/Icon.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { ago, date } from '@/lib/format';

const props = defineProps({ nutritionist: Object, stats: Object, patients: Array });
const n = props.nutritionist;
const confirmDelete = ref(false);
const busy = ref(false);
const archive = () => {
    busy.value = true;
    router.delete(route('admin.nutritionists.destroy', n.id), { onFinish: () => (busy.value = false) });
};
</script>

<template>
    <AppLayout :title="n.name" :crumbs="[{ label: 'Administration', href: route('admin.dashboard') }, { label: 'Nutritionists', href: route('admin.nutritionists.index') }, { label: n.name }]">
        <template #actions>
            <template v-if="n.status !== 'deleted'">
                <button class="btn-secondary" @click="router.patch(route('admin.nutritionists.status', n.id), {}, { preserveScroll: true })">
                    <Icon :name="n.status === 'active' ? 'pause' : 'play'" :size="17" />{{ n.status === 'active' ? 'Suspend' : 'Re-activate' }}
                </button>
                <button class="btn-danger" @click="confirmDelete = true"><Icon name="trash" :size="17" />Archive</button>
            </template>
            <button v-else class="btn-primary" @click="router.post(route('admin.nutritionists.restore', n.id))"><Icon name="refresh" :size="17" />Restore</button>
        </template>

        <div class="grid gap-4 lg:grid-cols-[340px_1fr]">
            <aside class="card card-pad h-fit">
                <Avatar :name="n.name" :src="n.avatar_url" :size="64" />
                <h1 class="mt-4 text-[23px] font-semibold tracking-[-0.02em]">{{ n.name }}</h1>
                <p class="text-[16px] text-muted">{{ n.title || n.specialization }}</p>
                <div class="mt-3 flex flex-wrap gap-1.5">
                    <span v-if="n.status === 'active'" class="chip bg-zg-50 text-zg"><span class="dot bg-zg" />Active</span>
                    <span v-else-if="n.status === 'suspended'" class="chip bg-zy-50 text-zy"><span class="dot bg-zy" />Suspended</span>
                    <span v-else class="chip-neutral">Archived</span>
                    <span v-if="n.must_change_password" class="chip-neutral">Invite pending</span>
                </div>
                <dl class="mt-6 space-y-3 border-t border-line pt-5 text-[16px]">
                    <div class="flex justify-between gap-3"><dt class="text-muted">Email</dt><dd class="truncate font-medium">{{ n.email }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Phone</dt><dd class="font-medium">{{ n.phone || '—' }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Licence</dt><dd class="num font-medium">{{ n.license_number }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Clinic</dt><dd class="text-right font-medium">{{ n.clinic_name || '—' }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Joined</dt><dd class="font-medium">{{ date(n.created_at) }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Last sign-in</dt><dd class="font-medium">{{ n.last_login_at ? ago(n.last_login_at) : 'Never' }}</dd></div>
                </dl>
                <div v-if="n.bio" class="mt-5 border-t border-line pt-5">
                    <h3 class="eyebrow mb-2">Bio</h3>
                    <p class="whitespace-pre-line text-[16px] leading-relaxed text-ink-2">{{ n.bio }}</p>
                </div>
                <div v-if="n.qualifications.length" class="mt-5 border-t border-line pt-5">
                    <h3 class="eyebrow mb-2">Qualifications</h3>
                    <ul class="space-y-2 text-[16px]"><li v-for="q in n.qualifications" :key="q.degree"><p class="font-medium">{{ q.degree }}</p><p class="text-[15.5px] text-muted">{{ q.institution }} · {{ q.year }}</p></li></ul>
                </div>
            </aside>

            <div class="space-y-4">
                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="card card-pad"><p class="text-[16px] font-semibold text-muted">Patients</p><p class="num mt-3 text-[32px] font-semibold">{{ n.patients_count }}</p></div>
                    <div class="card card-pad"><p class="text-[16px] font-semibold text-muted">Meals logged (7 days)</p><p class="num mt-3 text-[32px] font-semibold">{{ stats.meals_7d }}</p><p class="mt-1 text-[15.5px] text-muted"><span class="num">{{ stats.meals_7d ? Math.round((stats.green_7d / stats.meals_7d) * 100) : 0 }}%</span> green</p></div>
                    <div class="card card-pad"><p class="text-[16px] font-semibold text-muted">Messages (7 days)</p><p class="num mt-3 text-[32px] font-semibold">{{ stats.messages_7d }}</p></div>
                </div>
                <section class="card overflow-hidden">
                    <div class="card-head"><div><h2 class="card-title">Assigned Patients</h2><p class="card-sub">Clinical data stays with the nutritionist; admins see account status only.</p></div></div>
                    <table v-if="patients.length" class="table">
                        <thead><tr><th>Patient</th><th>Status</th><th>Last meal logged</th></tr></thead>
                        <tbody>
                            <tr v-for="p in patients" :key="p.id">
                                <td><div class="flex items-center gap-3"><Avatar :name="p.name" :initials="p.initials" :size="28" /><div><p class="font-semibold">{{ p.name }}</p><p class="text-[15.5px] text-muted">{{ p.email }}</p></div></div></td>
                                <td><span :class="['chip', p.status === 'active' ? 'bg-zg-50 text-zg' : 'bg-zy-50 text-zy']">{{ p.status }}</span></td>
                                <td class="text-[16px] text-muted">{{ ago(p.last_meal_logged_at) }}</td>
                            </tr>
                        </tbody>
                    </table>
                    <EmptyState v-else icon="users" title="No Patients Yet" text="Patients appear here once this nutritionist registers them." />
                </section>
            </div>
        </div>

        <ConfirmDialog :show="confirmDelete" :title="`Archive ${n.name}?`" message="The account is suspended and moved to the archive (soft delete). Patient records are kept and the account can be restored later." confirm-label="Archive" danger :busy="busy" @close="confirmDelete = false" @confirm="archive" />
    </AppLayout>
</template>
