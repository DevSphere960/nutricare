<script setup>
import { nextTick, ref } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Field from '@/Components/Field.vue';
import Icon from '@/Components/Icon.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import { useT } from '@/lib/i18n';

const props = defineProps({ restaurant: Object, codes: Array });
const { t, locale } = useT();
const page = usePage();
const ago = (iso) => {
    const minutes = Math.round((new Date(iso).getTime() - Date.now()) / 60000);
    const rtf = new Intl.RelativeTimeFormat(locale.value, { numeric: 'auto' });
    if (Math.abs(minutes) < 60) return rtf.format(minutes, 'minute');
    if (Math.abs(minutes) < 1440) return rtf.format(Math.round(minutes / 60), 'hour');
    return rtf.format(Math.round(minutes / 1440), 'day');
};

const form = useForm({ label: '' });
const add = () => form.post(route('restaurant.qr.store'), { preserveScroll: true, onSuccess: () => form.reset() });

const editing = ref(null);
const editLabel = ref('');
function startEdit(c) {
    editing.value = c.id;
    editLabel.value = c.label;
}
function saveLabel(c) {
    router.put(route('restaurant.qr.update', c.id), { label: editLabel.value, is_active: c.is_active }, { preserveScroll: true, onSuccess: () => (editing.value = null) });
}
const toggleActive = (c) => router.put(route('restaurant.qr.update', c.id), { label: c.label, is_active: !c.is_active }, { preserveScroll: true });

const confirm = ref(null);
const busy = ref(false);
function runConfirm() {
    busy.value = true;
    router[confirm.value.method](confirm.value.url, {}, { preserveScroll: true, onFinish: () => { busy.value = false; confirm.value = null; } });
}

async function copy(url) {
    await navigator.clipboard?.writeText(url);
    window.dispatchEvent(new CustomEvent('toast', { detail: { text: t('qr.copied') } }));
}

/* Print one table card: only the teleported card is visible in print (see <style>). */
const printing = ref(null);
async function print(c) {
    printing.value = c;
    await nextTick();
    window.print();
}
</script>

<template>
    <AppLayout :title="t('qr.title')" :crumbs="[{ label: t('nav.overview'), href: route('restaurant.dashboard') }, { label: t('qr.title') }]">
        <div class="mb-6">
            <h1 class="text-[30px] font-semibold tracking-[-0.03em]">{{ t('qr.title') }}</h1>
            <p class="mt-1 max-w-[760px] text-[16.5px] text-muted">{{ t('qr.subtitle') }}</p>
        </div>

        <p v-if="!restaurant.published" class="mb-4 flex items-start gap-2.5 rounded-[12px] border border-zy/30 bg-zy-50 p-3.5 text-[16px]"><Icon name="alert" :size="19" class="mt-0.5 text-zy" />{{ t('qr.not_live') }}</p>
        <p v-if="page.props.errors.code" class="mb-4 rounded-[12px] border border-zr/30 bg-zr-50 p-3.5 text-[16px] text-zr">{{ page.props.errors.code }}</p>

        <form class="card mb-5 flex flex-wrap items-end gap-3 p-4" @submit.prevent="add">
            <Field :label="t('qr.label')" :error="form.errors.label" class="min-w-[260px] flex-1">
                <input v-model="form.label" class="input" :placeholder="t('qr.label_ph')" maxlength="80" />
            </Field>
            <button class="btn-primary" :disabled="form.processing || !form.label"><Icon name="plus" :size="18" />{{ t('qr.add') }}</button>
        </form>

        <div class="grid gap-4 sm:grid-cols-2 2xl:grid-cols-3">
            <article v-for="c in codes" :key="c.id" :class="['card flex flex-col p-5', !c.is_active && 'opacity-70']">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <form v-if="editing === c.id" class="flex gap-2" @submit.prevent="saveLabel(c)">
                            <input v-model="editLabel" class="input h-10" maxlength="80" />
                            <button class="btn-primary btn-sm">{{ t('common.save') }}</button>
                        </form>
                        <button v-else class="text-left text-[19px] font-bold hover:underline" @click="startEdit(c)">{{ c.label }}</button>
                        <p class="mt-0.5 text-[14.5px] text-muted">
                            <span class="num">{{ t('qr.scans', { n: c.scans_count }) }}</span> ·
                            {{ c.last_scanned_at ? t('qr.last', { when: ago(c.last_scanned_at) }) : t('qr.never') }}
                        </p>
                    </div>
                    <span v-if="!c.is_active" class="chip-neutral">{{ t('qr.inactive') }}</span>
                </div>

                <div class="mx-auto my-4 w-full max-w-[240px] rounded-[14px] border border-line bg-white p-2 [&>svg]:h-auto [&>svg]:w-full" v-html="c.svg" />

                <button class="mb-3 flex items-center gap-2 truncate rounded-[10px] bg-canvas px-3 py-2 text-left text-[14px] text-muted hover:text-ink" :title="t('qr.copy')" @click="copy(c.url)">
                    <Icon name="link" :size="15" /><span class="truncate">{{ c.url }}</span><Icon name="copy" :size="15" class="ml-auto" />
                </button>

                <div class="mt-auto flex flex-wrap gap-1.5">
                    <a :href="route('restaurant.qr.download', { code: c.id, format: 'svg' })" class="btn-secondary btn-sm"><Icon name="download" :size="15" />SVG</a>
                    <a :href="route('restaurant.qr.download', { code: c.id, format: 'png' })" class="btn-secondary btn-sm"><Icon name="download" :size="15" />PNG</a>
                    <button class="btn-secondary btn-sm" @click="print(c)"><Icon name="printer" :size="15" />{{ t('qr.print') }}</button>
                </div>
                <div class="mt-1.5 flex flex-wrap gap-1.5">
                    <button class="btn-ghost btn-sm" @click="toggleActive(c)"><Icon :name="c.is_active ? 'pause' : 'play'" :size="14" />{{ c.is_active ? t('qr.deactivate') : t('qr.activate') }}</button>
                    <button class="btn-ghost btn-sm" @click="confirm = { method: 'post', url: route('restaurant.qr.rotate', c.id), title: t('qr.rotate_title'), message: t('qr.rotate_text'), label: t('qr.rotate') }"><Icon name="refresh" :size="14" />{{ t('qr.rotate') }}</button>
                    <button v-if="codes.length > 1" class="btn-ghost btn-sm text-zr" @click="confirm = { method: 'delete', url: route('restaurant.qr.destroy', c.id), title: t('qr.delete_title'), message: t('qr.delete_text'), label: t('common.delete'), danger: true }"><Icon name="trash" :size="14" />{{ t('common.delete') }}</button>
                </div>
            </article>
        </div>

        <ConfirmDialog :show="!!confirm" :title="confirm?.title" :message="confirm?.message" :confirm-label="confirm?.label" :danger="confirm?.danger" :busy="busy" @close="confirm = null" @confirm="runConfirm" />

        <Teleport to="body">
            <div v-if="printing" class="qr-print-card">
                <img v-if="restaurant.logo_url" :src="restaurant.logo_url" alt="" class="qr-print-logo" />
                <p class="qr-print-name">{{ restaurant.name }}</p>
                <div class="qr-print-code" v-html="printing.svg" />
                <p class="qr-print-tr">{{ t('qr.card_scan') }}</p>
                <p class="qr-print-en">{{ t('qr.card_scan_en') }}</p>
                <p class="qr-print-label">{{ printing.label }}</p>
            </div>
        </Teleport>
    </AppLayout>
</template>

<style>
.qr-print-card { display: none; }
@media print {
    body > *:not(.qr-print-card) { display: none !important; }
    .qr-print-card { display: flex; flex-direction: column; align-items: center; justify-content: center; min-height: 100vh; text-align: center; font-family: 'Plus Jakarta Sans Variable', sans-serif; color: #0F172A; }
    .qr-print-logo { width: 80px; height: 80px; object-fit: contain; margin-bottom: 12px; }
    .qr-print-name { font-size: 30px; font-weight: 700; margin-bottom: 18px; }
    .qr-print-code { width: 9cm; }
    .qr-print-code svg { width: 100%; height: auto; }
    .qr-print-tr { margin-top: 18px; font-size: 22px; font-weight: 700; }
    .qr-print-en { font-size: 18px; color: #475569; }
    .qr-print-label { margin-top: 24px; font-size: 14px; color: #94A3B8; }
}
</style>
