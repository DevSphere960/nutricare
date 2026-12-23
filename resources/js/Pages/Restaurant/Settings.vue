<script setup>
import { ref } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Field from '@/Components/Field.vue';
import Icon from '@/Components/Icon.vue';
import FormSection from '@/Components/Form/FormSection.vue';
import TranslatableInput from '@/Components/Form/TranslatableInput.vue';
import { useT } from '@/lib/i18n';
import { date } from '@/lib/format';

const props = defineProps({ restaurant: Object, account: Object });
const { t } = useT();
const r = props.restaurant;

const form = useForm({
    description: { ...r.description },
    opening_hours: { ...r.opening_hours },
    cuisine: r.cuisine ?? '',
    address: r.address ?? '',
    city: r.city ?? '',
    phone: r.phone ?? '',
    email: r.email ?? '',
    default_locale: r.default_locale,
    show_prices: r.show_prices,
    logo: null,
    cover: null,
    remove_logo: false,
    remove_cover: false,
});
const previews = ref({ logo: r.logo_url, cover: r.cover_url });
function pick(kind, e) {
    const file = e.target.files[0];
    if (!file) return;
    form[kind] = file;
    form[`remove_${kind}`] = false;
    previews.value[kind] = URL.createObjectURL(file);
}
function remove(kind) {
    form[kind] = null;
    form[`remove_${kind}`] = true;
    previews.value[kind] = null;
}
const save = () => form.transform((d) => ({ ...d, _method: 'put' })).post(route('restaurant.settings.update'), { preserveScroll: true, forceFormData: true });

const declaration = useForm({ accept: false });
const accept = () => declaration.post(route('restaurant.settings.declaration'), { preserveScroll: true });
</script>

<template>
    <AppLayout :title="t('settings.title')" :crumbs="[{ label: t('nav.overview'), href: route('restaurant.dashboard') }, { label: t('settings.title') }]">
        <template #actions>
            <button class="btn-primary" :disabled="form.processing" @click="save"><Icon name="check" :size="18" />{{ form.processing ? t('common.saving') : t('common.save') }}</button>
        </template>

        <div class="mb-6">
            <h1 class="text-[30px] font-semibold tracking-[-0.03em]">{{ r.name }}</h1>
            <p class="mt-1 text-[16.5px] text-muted">{{ t('settings.subtitle') }} {{ t('settings.name_note') }}</p>
        </div>

        <div class="grid gap-5 xl:grid-cols-[1fr_380px]">
            <form class="space-y-5" @submit.prevent="save">
                <FormSection icon="utensils" :title="t('settings.profile')">
                    <TranslatableInput v-model="form.description" :label="t('settings.description')" field="description" :errors="form.errors" textarea :rows="3" :maxlength="1000" />
                    <TranslatableInput v-model="form.opening_hours" :label="t('settings.hours')" field="opening_hours" :errors="form.errors" :maxlength="200" :placeholder="{ tr: 'Her gün 11:00–23:00', en: 'Daily 11:00–23:00' }" />
                    <div class="grid gap-4 sm:grid-cols-2">
                        <Field :label="t('settings.cuisine')" optional :error="form.errors.cuisine"><input v-model="form.cuisine" class="input" /></Field>
                        <Field :label="t('settings.city')" optional :error="form.errors.city"><input v-model="form.city" class="input" /></Field>
                    </div>
                    <Field :label="t('settings.address')" optional :error="form.errors.address"><input v-model="form.address" class="input" /></Field>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <Field :label="t('settings.phone')" optional :error="form.errors.phone"><input v-model="form.phone" class="input" /></Field>
                        <Field :label="t('settings.email')" optional :error="form.errors.email"><input v-model="form.email" type="email" class="input" /></Field>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <Field :label="t('settings.default_locale')" :error="form.errors.default_locale">
                            <div class="seg w-full">
                                <button type="button" class="flex-1" :class="{ on: form.default_locale === 'tr' }" @click="form.default_locale = 'tr'">Türkçe</button>
                                <button type="button" class="flex-1" :class="{ on: form.default_locale === 'en' }" @click="form.default_locale = 'en'">English</button>
                            </div>
                        </Field>
                        <label class="mt-8 flex items-center gap-2.5 text-[16px] font-medium text-ink-2"><input v-model="form.show_prices" type="checkbox" class="size-5 accent-[#2E8B57]" />{{ t('settings.show_prices') }}</label>
                    </div>
                </FormSection>

                <FormSection icon="image" :title="t('settings.images')">
                    <div class="grid gap-5 sm:grid-cols-[160px_1fr]">
                        <Field :label="t('settings.logo')" :error="form.errors.logo">
                            <div class="grid size-32 place-items-center overflow-hidden rounded-[18px] border border-line bg-canvas-2 text-faint">
                                <img v-if="previews.logo" :src="previews.logo" alt="" class="size-full object-cover" /><Icon v-else name="image" :size="26" />
                            </div>
                            <div class="mt-2 flex gap-2">
                                <label class="btn-secondary btn-sm cursor-pointer">{{ t('settings.upload') }}<input type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="pick('logo', $event)" /></label>
                                <button v-if="previews.logo" type="button" class="btn-ghost btn-sm" @click="remove('logo')">{{ t('settings.remove') }}</button>
                            </div>
                        </Field>
                        <Field :label="t('settings.cover')" :error="form.errors.cover">
                            <div class="grid aspect-[3/1] w-full place-items-center overflow-hidden rounded-[18px] border border-line bg-canvas-2 text-faint">
                                <img v-if="previews.cover" :src="previews.cover" alt="" class="size-full object-cover" /><Icon v-else name="image" :size="26" />
                            </div>
                            <div class="mt-2 flex gap-2">
                                <label class="btn-secondary btn-sm cursor-pointer">{{ t('settings.upload') }}<input type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="pick('cover', $event)" /></label>
                                <button v-if="previews.cover" type="button" class="btn-ghost btn-sm" @click="remove('cover')">{{ t('settings.remove') }}</button>
                            </div>
                        </Field>
                    </div>
                </FormSection>
            </form>

            <aside class="h-fit space-y-4">
                <section id="declaration" :class="['card card-pad', !r.declaration_accepted_at && 'ring-2 ring-zy/40']">
                    <h2 class="flex items-center gap-2 text-[18px] font-bold"><Icon name="shield" :size="20" class="text-brand" />{{ t('settings.declaration') }}</h2>
                    <p class="mt-3 text-[15.5px] leading-relaxed text-ink-2">{{ t('settings.declaration_body') }}</p>
                    <p v-if="r.declaration_accepted_at" class="mt-4 flex items-center gap-2 font-semibold text-zg"><Icon name="check" :size="18" />{{ t('settings.declaration_done', { date: date(r.declaration_accepted_at) }) }}</p>
                    <form v-else class="mt-4 space-y-3" @submit.prevent="accept">
                        <label class="flex items-start gap-2.5 text-[16px] font-medium"><input v-model="declaration.accept" type="checkbox" class="mt-0.5 size-5 accent-[#2E8B57]" />{{ t('settings.declaration_accept') }}</label>
                        <p v-if="declaration.errors.accept" class="error">{{ declaration.errors.accept }}</p>
                        <button class="btn-primary w-full" :disabled="!declaration.accept || declaration.processing">{{ t('common.confirm') }}</button>
                    </form>
                </section>

                <section class="card card-pad text-[16px]">
                    <dl class="space-y-3">
                        <div class="flex justify-between gap-3"><dt class="text-muted">{{ t('settings.plan') }}</dt><dd class="text-right font-medium">{{ r.plan || '—' }}<span v-if="r.plan_ends_at" class="block text-[14.5px] text-muted">{{ t('settings.plan_until', { date: date(r.plan_ends_at) }) }}</span></dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-muted">E-mail</dt><dd class="truncate font-medium">{{ account.email }}</dd></div>
                    </dl>
                    <Link :href="route('password.change')" class="btn-secondary mt-4 w-full"><Icon name="key" :size="17" />{{ t('settings.password') }}</Link>
                </section>
            </aside>
        </div>
    </AppLayout>
</template>
