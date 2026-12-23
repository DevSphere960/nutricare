<script setup>
import { computed, ref } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Field from '@/Components/Field.vue';
import Icon from '@/Components/Icon.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import FormSection from '@/Components/Form/FormSection.vue';
import UnitInput from '@/Components/Form/UnitInput.vue';
import TranslatableInput from '@/Components/Form/TranslatableInput.vue';
import NutritionLabel from '@/Components/NutritionLabel.vue';
import { useT } from '@/lib/i18n';
import { energyDeviation, money } from '@/lib/nutrition';
import { date } from '@/lib/format';

const props = defineProps({ item: Object, categories: Array, preselectCategory: Number, catalogue: Array, vocabulary: Object, currency: String, rules: Object });
const { t, locale } = useT();

const blank = { tr: '', en: '' };
const i = props.item;
const form = useForm({
    menu_category_id: i?.menu_category_id ?? props.preselectCategory ?? null,
    name: i ? { ...i.name } : { ...blank },
    description: i ? { ...i.description } : { ...blank },
    contents: i ? { ...i.contents } : { ...blank },
    serving_label: i ? { ...i.serving_label } : { ...blank },
    price: i?.price ?? '',
    serving_size_g: i?.serving_size_g ?? '',
    energy_kcal: i?.energy_kcal ?? '',
    fat_g: i?.fat_g ?? '',
    saturates_g: i?.saturates_g ?? '',
    carbs_g: i?.carbs_g ?? '',
    sugars_g: i?.sugars_g ?? '',
    fiber_g: i?.fiber_g ?? '',
    protein_g: i?.protein_g ?? '',
    salt_g: i?.salt_g ?? '',
    nutrients: { ...(i?.nutrients ?? {}) },
    allergens: [...(i?.allergens ?? [])],
    allergen_free_confirmed: i?.allergen_free_confirmed ?? false,
    dietary_tags: [...(i?.dietary_tags ?? [])],
    nutrition_source: i?.nutrition_source ?? 'recipe_calculation',
    nutrition_reference: i?.nutrition_reference ?? '',
    image: null,
    remove_image: false,
    is_available: i?.is_available ?? true,
    is_featured: i?.is_featured ?? false,
});

const mainCategories = computed(() => props.categories.filter((c) => !c.parent_id));
const subsOf = (id) => props.categories.filter((c) => c.parent_id === id);

/* ----------------------------------------------------------- photo upload */
const preview = ref(i?.image_url ?? null);
function pickImage(e) {
    const file = e.target.files[0];
    if (!file) return;
    form.image = file;
    form.remove_image = false;
    preview.value = URL.createObjectURL(file);
}
function removeImage() {
    form.image = null;
    form.remove_image = true;
    preview.value = null;
}

/* --------------------------------------------------------------- nutrition */
const optional = computed(() => {
    const groups = { fat: [], carbohydrate: [], vitamin: [], mineral: [] };
    props.catalogue.filter((n) => !n.column).forEach((n) => groups[n.group]?.push(n));
    return groups;
});
const showOptional = ref(Object.values(i?.nutrients ?? {}).some((v) => v !== null && v !== ''));

const nutrition = computed(() => ({
    serving_g: Number(form.serving_size_g) || 0,
    energy_kcal: Number(form.energy_kcal) || 0,
    energy_kj: Math.round((Number(form.energy_kcal) || 0) * 4.184),
    fat_g: Number(form.fat_g) || 0,
    saturates_g: Number(form.saturates_g) || 0,
    carbs_g: Number(form.carbs_g) || 0,
    sugars_g: Number(form.sugars_g) || 0,
    fiber_g: form.fiber_g === '' || form.fiber_g === null ? null : Number(form.fiber_g),
    protein_g: Number(form.protein_g) || 0,
    salt_g: Number(form.salt_g) || 0,
    extra: Object.fromEntries(Object.entries(form.nutrients).filter(([, v]) => v !== '' && v !== null && v !== undefined).map(([k, v]) => [k, Number(v)])),
}));
const sodiumMg = computed(() => Math.round(((Number(form.salt_g) || 0) * 1000) / props.rules.salt_per_sodium));
const atwater = computed(() => (form.energy_kcal === '' ? null : energyDeviation(nutrition.value, props.rules.energy_factors)));
const atwaterWarn = computed(() => atwater.value
    && atwater.value.deviation > props.rules.energy_tolerance
    && Math.abs(nutrition.value.energy_kcal - atwater.value.estimate) > props.rules.energy_tolerance_kcal);
const per100 = (v) => (nutrition.value.serving_g && v !== '' && v !== null ? ((Number(v) * 100) / nutrition.value.serving_g).toLocaleString(locale.value === 'tr' ? 'tr-TR' : 'en-GB', { maximumFractionDigits: 1 }) : '—');

const mandatory = [
    { key: 'energy_kcal', label: 'item.energy', unit: 'kcal', step: 1 },
    { key: 'fat_g', label: 'item.fat', unit: 'g' },
    { key: 'saturates_g', label: 'item.saturates', unit: 'g', sub: true },
    { key: 'carbs_g', label: 'item.carbs', unit: 'g' },
    { key: 'sugars_g', label: 'item.sugars', unit: 'g', sub: true },
    { key: 'fiber_g', label: 'item.fibre', unit: 'g', optional: true },
    { key: 'protein_g', label: 'item.protein', unit: 'g' },
    { key: 'salt_g', label: 'item.salt', unit: 'g', step: 0.01 },
];

/* --------------------------------------------------------- allergens, tags */
function toggleIn(list, value) {
    const at = form[list].indexOf(value);
    at === -1 ? form[list].push(value) : form[list].splice(at, 1);
    if (list === 'allergens' && form.allergens.length) form.allergen_free_confirmed = false;
}
function confirmAllergenFree(checked) {
    form.allergen_free_confirmed = checked;
    if (checked) form.allergens = [];
}

/* --------------------------------------------------------------------- save */
function save() {
    const opts = { preserveScroll: true, forceFormData: true };
    if (i) {
        form.transform((data) => ({ ...data, _method: 'put' })).post(route('restaurant.items.update', i.id), opts);
    } else {
        form.post(route('restaurant.items.store'), opts);
    }
}
const confirmDelete = ref(false);
const deleting = ref(false);
const destroy = () => {
    deleting.value = true;
    router.delete(route('restaurant.items.destroy', i.id), { onFinish: () => (deleting.value = false) });
};
const previewName = computed(() => form.name[locale.value] || form.name.tr || t('item.new'));
</script>

<template>
    <AppLayout :title="i ? t('item.edit') : t('item.new')" :crumbs="[{ label: t('menu.title'), href: route('restaurant.menu') }, { label: i ? (i.name[locale] || i.name.tr) : t('item.new') }]">
        <template #actions>
            <button v-if="i" class="btn-danger" @click="confirmDelete = true"><Icon name="trash" :size="17" />{{ t('common.delete') }}</button>
            <Link :href="route('restaurant.menu')" class="btn-secondary">{{ t('common.cancel') }}</Link>
            <button class="btn-primary" :disabled="form.processing" @click="save"><Icon name="check" :size="18" />{{ form.processing ? t('common.saving') : t('item.save') }}</button>
        </template>

        <div class="grid gap-5 xl:grid-cols-[1fr_420px]">
            <form class="space-y-5" @submit.prevent="save">
                <!-- Basics -->
                <FormSection step="1" :title="t('item.tab_basics')">
                    <TranslatableInput v-model="form.name" :label="t('item.name')" field="name" :errors="form.errors" required :maxlength="120" :placeholder="{ tr: 'İskender kebap', en: 'Iskender kebab' }" />
                    <TranslatableInput v-model="form.description" :label="t('item.description')" field="description" :errors="form.errors" textarea :rows="2" :maxlength="1000" />
                    <TranslatableInput v-model="form.contents" :label="t('item.contents')" field="contents" :errors="form.errors" textarea :rows="2" :maxlength="500" :hint="t('item.contents_hint')" />
                    <div class="grid gap-4 sm:grid-cols-2">
                        <Field :label="t('item.category')" required :error="form.errors.menu_category_id">
                            <select v-model="form.menu_category_id" :class="['input', form.errors.menu_category_id && 'input-invalid']">
                                <option :value="null" disabled>{{ t('item.choose_category') }}</option>
                                <template v-for="m in mainCategories" :key="m.id">
                                    <option :value="m.id">{{ m.name }}</option>
                                    <option v-for="s in subsOf(m.id)" :key="s.id" :value="s.id">&nbsp;&nbsp;↳ {{ s.name }}</option>
                                </template>
                            </select>
                        </Field>
                        <Field :label="t('item.price')" optional :error="form.errors.price">
                            <UnitInput v-model="form.price" :unit="currency" :step="0.01" min="0" :invalid="!!form.errors.price" />
                        </Field>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-[200px_1fr]">
                        <Field :label="t('item.serving_g')" required :error="form.errors.serving_size_g">
                            <UnitInput v-model="form.serving_size_g" unit="g" :step="1" min="1" :invalid="!!form.errors.serving_size_g" />
                        </Field>
                        <TranslatableInput v-model="form.serving_label" :label="t('item.serving_label')" field="serving_label" :errors="form.errors" :maxlength="60" :placeholder="{ tr: '1 porsiyon', en: '1 portion' }" />
                    </div>
                    <Field :label="t('item.photo')" optional :hint="t('item.photo_hint')" :error="form.errors.image">
                        <div class="flex items-center gap-4">
                            <div class="grid size-24 shrink-0 place-items-center overflow-hidden rounded-[14px] border border-line bg-canvas-2 text-faint">
                                <img v-if="preview" :src="preview" alt="" class="size-full object-cover" />
                                <Icon v-else name="image" :size="26" />
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <label class="btn-secondary btn-sm cursor-pointer"><Icon name="image" :size="16" />{{ t('settings.upload') }}<input type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="pickImage" /></label>
                                <button v-if="preview" type="button" class="btn-ghost btn-sm" @click="removeImage">{{ t('item.remove_photo') }}</button>
                            </div>
                        </div>
                    </Field>
                    <div class="flex flex-wrap gap-5">
                        <label class="flex items-center gap-2.5 text-[16px] font-medium text-ink-2"><input v-model="form.is_available" type="checkbox" class="size-5 accent-[#2E8B57]" />{{ t('item.available') }}</label>
                        <label class="flex items-center gap-2.5 text-[16px] font-medium text-ink-2"><input v-model="form.is_featured" type="checkbox" class="size-5 accent-[#2E8B57]" />{{ t('item.featured') }}</label>
                    </div>
                </FormSection>

                <!-- Nutrition -->
                <FormSection step="2" :title="t('item.tab_nutrition')" :description="t('item.nutrition_intro')">
                    <div>
                        <p class="eyebrow mb-2">{{ t('item.mandatory') }}</p>
                        <div class="overflow-hidden rounded-[12px] border border-line">
                            <div class="grid grid-cols-[1fr_170px_90px] gap-3 border-b border-line bg-canvas px-4 py-2 text-[14px] font-semibold text-muted">
                                <span /><span>{{ t('item.per_serving') }}</span><span class="text-right">{{ t('item.per_100') }}</span>
                            </div>
                            <div v-for="row in mandatory" :key="row.key" class="grid grid-cols-[1fr_170px_90px] items-center gap-3 border-b border-line-2 px-4 py-2 last:border-0">
                                <label :for="'n-' + row.key" :class="['text-[16px]', row.sub ? 'pl-5 text-ink-2' : 'font-semibold']">
                                    <span v-if="row.sub" class="text-muted">{{ t('item.of_which') + ' ' }}</span>{{ t(row.label) }}
                                    <span v-if="row.optional" class="ml-1 rounded-full bg-canvas-2 px-2 py-0.5 text-[12.5px] font-medium text-muted">{{ t('common.optional') }}</span>
                                    <p v-if="form.errors[row.key]" class="error mt-0.5 font-normal">{{ form.errors[row.key] }}</p>
                                </label>
                                <UnitInput :id="'n-' + row.key" v-model="form[row.key]" :unit="row.unit" :step="row.step ?? 0.1" min="0" :invalid="!!form.errors[row.key]" />
                                <span class="num text-right text-[15px] text-muted">{{ per100(form[row.key]) }}</span>
                            </div>
                        </div>
                        <p class="hint">{{ t('item.salt_hint', { mg: sodiumMg }) }}</p>
                        <div v-if="atwater" :class="['mt-3 flex items-start gap-2.5 rounded-[10px] border p-3 text-[15.5px]', atwaterWarn ? 'border-zy/30 bg-zy-50 text-ink' : 'border-zg/20 bg-zg-50 text-ink-2']">
                            <Icon :name="atwaterWarn ? 'alert' : 'check'" :size="18" :class="['mt-0.5', atwaterWarn ? 'text-zy' : 'text-zg']" />
                            <span>{{ t(atwaterWarn ? 'item.atwater_warn' : 'item.atwater_ok', { kcal: atwater.estimate, pct: Math.round(atwater.deviation * 100) }) }}</span>
                        </div>
                    </div>

                    <div>
                        <button type="button" class="flex w-full items-center justify-between rounded-[12px] border border-line bg-canvas px-4 py-3 text-left" @click="showOptional = !showOptional">
                            <span><span class="block text-[16.5px] font-semibold">{{ t('item.optional') }}</span><span class="block text-[14.5px] text-muted">{{ t('item.optional_hint') }}</span></span>
                            <Icon name="chevron-down" :size="19" :class="['shrink-0 transition-transform', showOptional && 'rotate-180']" />
                        </button>
                        <div v-if="showOptional" class="mt-3 grid gap-x-4 gap-y-3 sm:grid-cols-2">
                            <template v-for="(list, group) in optional" :key="group">
                                <Field v-for="n in list" :key="n.code" :label="n.name + (n.nrv ? ` (NRV ${n.nrv} ${n.unit})` : '')" :error="form.errors['nutrients.' + n.code]">
                                    <UnitInput v-model="form.nutrients[n.code]" :unit="n.unit" :step="0.001" min="0" />
                                </Field>
                            </template>
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <Field :label="t('item.source')" required :error="form.errors.nutrition_source">
                            <select v-model="form.nutrition_source" class="input">
                                <option v-for="(label, key) in vocabulary.sources" :key="key" :value="key">{{ label }}</option>
                            </select>
                        </Field>
                        <Field :label="t('item.source_ref')" optional :hint="t('item.source_ref_hint')" :error="form.errors.nutrition_reference">
                            <input v-model="form.nutrition_reference" class="input" maxlength="255" />
                        </Field>
                    </div>
                    <p v-if="i?.nutrition_updated_at" class="text-[14.5px] text-muted">{{ t('item.updated', { date: date(i.nutrition_updated_at) }) }}</p>
                </FormSection>

                <!-- Allergens & tags -->
                <FormSection step="3" :title="t('item.tab_allergens')" :description="t('item.allergens_intro')">
                    <div>
                        <p class="label">{{ t('item.allergens') }}<span class="ml-0.5 text-zr">*</span></p>
                        <div class="flex flex-wrap gap-2">
                            <button v-for="(label, code) in vocabulary.allergens" :key="code" type="button" :class="['pill', form.allergens.includes(code) && 'pill-on']" :aria-pressed="form.allergens.includes(code)" @click="toggleIn('allergens', code)">{{ label }}</button>
                        </div>
                        <label class="mt-3 flex items-center gap-2.5 rounded-[10px] border border-line bg-canvas p-3 text-[16px] font-medium text-ink-2">
                            <input type="checkbox" class="size-5 accent-[#2E8B57]" :checked="form.allergen_free_confirmed" @change="confirmAllergenFree($event.target.checked)" />{{ t('item.allergen_free') }}
                        </label>
                        <p v-if="form.errors.allergens" class="error">{{ form.errors.allergens }}</p>
                    </div>
                    <div>
                        <p class="label">{{ t('item.tags') }}</p>
                        <div class="flex flex-wrap gap-2">
                            <button v-for="(label, code) in vocabulary.tags" :key="code" type="button" :class="['pill', form.dietary_tags.includes(code) && 'pill-on']" :aria-pressed="form.dietary_tags.includes(code)" @click="toggleIn('dietary_tags', code)">{{ label }}</button>
                        </div>
                    </div>
                </FormSection>
            </form>

            <!-- Live label preview -->
            <aside class="h-fit space-y-3 xl:sticky xl:top-28">
                <div class="card overflow-hidden">
                    <div class="aspect-[16/9] bg-canvas-2">
                        <img v-if="preview" :src="preview" alt="" class="size-full object-cover" />
                        <div v-else class="grid size-full place-items-center text-faint"><Icon name="utensils" :size="34" /></div>
                    </div>
                    <div class="p-4">
                        <div class="flex items-start justify-between gap-3">
                            <p class="text-[18px] font-bold leading-tight">{{ previewName }}</p>
                            <p class="num shrink-0 font-semibold">{{ money(form.price === '' ? null : form.price, currency, locale) }}</p>
                        </div>
                        <p v-if="form.description[locale] || form.description.tr" class="mt-1 text-[15px] text-muted">{{ form.description[locale] || form.description.tr }}</p>
                        <p class="num mt-2 text-[15px] font-semibold text-ink-2">{{ nutrition.energy_kcal }} kcal · {{ nutrition.serving_g }} g</p>
                    </div>
                </div>
                <p class="eyebrow">{{ t('item.tab_preview') }} · <span class="font-normal">{{ t('item.preview_note') }}</span></p>
                <NutritionLabel :nutrition="nutrition" :catalogue="catalogue" :locale="locale" :significant-share="rules.significant_nrv_share" compact />
            </aside>
        </div>

        <ConfirmDialog :show="confirmDelete" :title="t('item.delete')" :message="t('item.delete_text')" :confirm-label="t('common.delete')" danger :busy="deleting" @close="confirmDelete = false" @confirm="destroy" />
    </AppLayout>
</template>
