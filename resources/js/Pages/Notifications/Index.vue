<script setup>
import { computed, onMounted, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Drawer from '@/Components/Drawer.vue';
import Field from '@/Components/Field.vue';
import Icon from '@/Components/Icon.vue';
import Pagination from '@/Components/Pagination.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { dateTime, titleCase } from '@/lib/format';

const props = defineProps({ history: Object, patients: Array, routes: Array, templates: Array });

const open = ref(false);
const form = useForm({ audience: 'single', patient_id: props.patients[0]?.id ?? null, title: '', body: '', action_route: 'general' });
const send = () => form.post(route('notifications.store'), { preserveScroll: true, onSuccess: () => { open.value = false; form.reset('title', 'body'); } });
const useTemplate = (t) => Object.assign(form, { title: t.title, body: t.body, action_route: t.action_route });
onMounted(() => new URLSearchParams(location.search).get('compose') && (open.value = true));

const routeIcon = { meal_log: 'utensils', goal_update: 'target', chat: 'chat', progress: 'trending-up', achievements: 'award', general: 'bell' };
const target = computed(() => (form.audience === 'all' ? `All ${props.patients.length} active patients` : props.patients.find((p) => p.id === form.patient_id)?.name ?? 'Select a patient'));
</script>

<template>
    <AppLayout title="Notifications" :crumbs="[{ label: 'Clinic', href: route('dashboard') }, { label: 'Notifications' }]">
        <template #actions>
            <button class="btn-primary" @click="open = true"><Icon name="send" :size="18" />New notification</button>
        </template>

        <div class="mb-6">
            <h1 class="text-[30px] font-semibold tracking-[-0.03em]">Push Notifications</h1>
            <p class="mt-1 text-[16.5px] text-muted">Send reminders and updates to patients' phones via Firebase Cloud Messaging. Every message also lands in the in-app inbox.</p>
        </div>

        <section class="card overflow-hidden">
            <div class="card-head"><div><h2 class="card-title">Sent History</h2><p class="card-sub">Broadcasts are grouped into a single row</p></div></div>
            <div class="overflow-x-auto">
                <table v-if="history.data.length" class="table">
                    <thead><tr><th>Message</th><th>Audience</th><th>Opens</th><th>Delivery</th><th class="text-right">Opened</th><th>Sent</th></tr></thead>
                    <tbody>
                        <tr v-for="n in history.data" :key="n.id">
                            <td class="max-w-[380px]">
                                <p class="truncate font-semibold">{{ n.title }}</p>
                                <p class="truncate text-[15.5px] text-muted">{{ n.body }}</p>
                            </td>
                            <td>
                                <span v-if="n.broadcast" class="chip-brand"><Icon name="users" :size="14" />All · <span class="num">{{ n.recipients }}</span></span>
                                <span v-else class="text-ink-2">{{ n.patient }}</span>
                            </td>
                            <td><span class="chip-neutral"><Icon :name="routeIcon[n.action_route]" :size="14" />{{ titleCase(n.action_route) }}</span></td>
                            <td class="text-[15.5px]">
                                <span v-if="n.sent" class="mr-2 text-zg"><span class="num font-semibold">{{ n.sent }}</span> pushed</span>
                                <span v-if="n.stored" class="mr-2 text-muted" title="No device token or FCM not configured: kept in the in-app inbox"><span class="num font-semibold">{{ n.stored }}</span> inbox</span>
                                <span v-if="n.failed" class="text-zr"><span class="num font-semibold">{{ n.failed }}</span> failed</span>
                                <span v-if="!n.sent && !n.stored && !n.failed" class="text-muted">Queued</span>
                            </td>
                            <td class="num text-right">{{ n.opened }}/{{ n.recipients }}</td>
                            <td class="num whitespace-nowrap text-[15.5px] text-muted">{{ dateTime(n.created_at) }}</td>
                        </tr>
                    </tbody>
                </table>
                <EmptyState v-else icon="bell" title="No Notifications Sent Yet" text="Reminders you send appear here with delivery and open counts.">
                    <button class="btn-secondary" @click="open = true">Compose the first one</button>
                </EmptyState>
            </div>
            <Pagination :meta="history" />
        </section>

        <Drawer :show="open" title="New Push Notification" subtitle="Delivered through FCM to the patient app" width="max-w-[600px]" @close="open = false">
            <form id="push" class="space-y-5" @submit.prevent="send">
                <Field label="Audience" :error="form.errors.audience">
                    <div class="seg flex w-full">
                        <button type="button" class="flex-1" :class="{ on: form.audience === 'single' }" @click="form.audience = 'single'">One patient</button>
                        <button type="button" class="flex-1" :class="{ on: form.audience === 'all' }" @click="form.audience = 'all'">All my patients</button>
                    </div>
                </Field>
                <Field v-if="form.audience === 'single'" label="Patient" :error="form.errors.patient_id">
                    <select v-model="form.patient_id" class="input"><option v-for="p in patients" :key="p.id" :value="p.id">{{ p.name }}</option></select>
                </Field>
                <div>
                    <p class="label">Templates</p>
                    <div class="flex flex-wrap gap-1.5">
                        <button v-for="t in templates" :key="t.title" type="button" class="chip-neutral h-7 border border-line hover:bg-canvas" @click="useTemplate(t)">{{ t.title }}</button>
                    </div>
                </div>
                <Field label="Title" :error="form.errors.title"><input v-model="form.title" maxlength="120" class="input" /></Field>
                <Field label="Message" :error="form.errors.body" :hint="`${form.body.length}/500`"><textarea v-model="form.body" rows="4" maxlength="500" class="input" /></Field>
                <Field label="Opens screen in the app" :error="form.errors.action_route">
                    <div class="grid grid-cols-3 gap-2">
                        <button v-for="r in routes" :key="r" type="button" :class="['flex items-center gap-2 rounded-[10px] border px-3 py-2 text-[16px] font-medium transition-colors', form.action_route === r ? 'border-transparent bg-[image:var(--gradient-brand)] text-white shadow-[0_6px_14px_-8px_rgb(20_83_45/0.7)]' : 'border-line hover:bg-canvas']" @click="form.action_route = r">
                            <Icon :name="routeIcon[r]" :size="17" />{{ titleCase(r) }}
                        </button>
                    </div>
                </Field>

                <div>
                    <p class="label">Preview</p>
                    <div class="rounded-[18px] bg-[linear-gradient(160deg,#1E3A2B,#0F172A)] p-4">
                        <div class="rounded-[14px] bg-white/90 p-3 backdrop-blur">
                            <div class="flex items-center gap-2 text-[14.5px] text-muted">
                                <span class="grid size-4 place-items-center rounded-[4px] bg-brand text-white"><Icon name="leaf" :size="12" :stroke="2.5" /></span>NUTRICARE<span class="ml-auto">now</span>
                            </div>
                            <p class="mt-1.5 text-[16px] font-semibold text-ink">{{ form.title || 'Notification title' }}</p>
                            <p class="text-[16px] leading-snug text-ink-2">{{ form.body || 'Your message appears here.' }}</p>
                        </div>
                        <p class="mt-2 text-center text-[14.5px] text-white/50">→ {{ target }}</p>
                    </div>
                </div>
            </form>
            <template #footer>
                <button class="btn-secondary" @click="open = false">Cancel</button>
                <button form="push" class="btn-primary" :disabled="form.processing || !form.title || !form.body"><Icon name="send" :size="18" />{{ form.audience === 'all' ? 'Broadcast' : 'Send' }}</button>
            </template>
        </Drawer>
    </AppLayout>
</template>
