<script setup>
import { computed, ref } from 'vue';
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Drawer from '@/Components/Drawer.vue';
import Field from '@/Components/Field.vue';
import Icon from '@/Components/Icon.vue';
import EmptyState from '@/Components/EmptyState.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import TranslatableInput from '@/Components/Form/TranslatableInput.vue';
import { useT } from '@/lib/i18n';
import { money } from '@/lib/nutrition';

const props = defineProps({ categories: Array, items: Array, currency: String, vocabulary: Object });
const { t, locale } = useT();
const page = usePage();

const mains = computed(() => props.categories.filter((c) => !c.parent_id));
const childrenOf = (id) => props.categories.filter((c) => c.parent_id === id);
const itemsOf = (id) => props.items.filter((i) => i.category_id === id);

/* ---------------------------------------------------------------- categories */
const drawer = ref(false);
const editing = ref(null);
const form = useForm({ name: { tr: '', en: '' }, description: { tr: '', en: '' }, parent_id: null, is_active: true });

function openCategory(category = null, parentId = null) {
    editing.value = category;
    form.defaults(category
        ? { name: { ...category.translations.name }, description: { ...category.translations.description }, parent_id: category.parent_id, is_active: category.is_active }
        : { name: { tr: '', en: '' }, description: { tr: '', en: '' }, parent_id: parentId, is_active: true }).reset();
    form.clearErrors();
    drawer.value = true;
}
function saveCategory() {
    const opts = { preserveScroll: true, onSuccess: () => (drawer.value = false) };
    editing.value ? form.put(route('restaurant.categories.update', editing.value.id), opts) : form.post(route('restaurant.categories.store'), opts);
}
const parentOptions = computed(() => mains.value.filter((c) => c.id !== editing.value?.id));

const confirm = ref(null);
const busy = ref(false);
function runConfirm() {
    busy.value = true;
    router.delete(confirm.value.url, { preserveScroll: true, onFinish: () => { busy.value = false; confirm.value = null; } });
}

/* ------------------------------------------------------------------- ordering */
function move(list, index, delta, type) {
    const ids = list.map((x) => x.id);
    const to = index + delta;
    if (to < 0 || to >= ids.length) return;
    [ids[index], ids[to]] = [ids[to], ids[index]];
    router.post(route('restaurant.menu.reorder'), { type, ids }, { preserveScroll: true });
}

const toggle = (i) => router.patch(route('restaurant.items.availability', i.id), {}, { preserveScroll: true });
</script>

<template>
    <AppLayout :title="t('menu.title')" :crumbs="[{ label: t('nav.overview'), href: route('restaurant.dashboard') }, { label: t('menu.title') }]">
        <template #actions>
            <button class="btn-secondary" @click="openCategory()"><Icon name="plus" :size="18" />{{ t('menu.add_category') }}</button>
            <Link v-if="categories.length" :href="route('restaurant.items.create')" class="btn-primary"><Icon name="plus" :size="19" />{{ t('menu.add_dish') }}</Link>
        </template>

        <div class="mb-6">
            <h1 class="text-[30px] font-semibold tracking-[-0.03em]">{{ t('menu.title') }}</h1>
            <p class="mt-1 text-[16.5px] text-muted">{{ t('menu.subtitle') }}</p>
        </div>

        <p v-if="page.props.errors.category" class="mb-4 rounded-[12px] border border-zr/30 bg-zr-50 p-3.5 text-[16px] text-zr">{{ page.props.errors.category }}</p>

        <div v-if="!categories.length" class="card">
            <EmptyState icon="utensils" :title="t('menu.empty')" :text="t('menu.empty_text')">
                <button class="btn-primary" @click="openCategory()"><Icon name="plus" :size="18" />{{ t('menu.add_category') }}</button>
            </EmptyState>
        </div>

        <div class="space-y-4">
            <section v-for="(main, mi) in mains" :key="main.id" class="card overflow-hidden">
                <header class="flex flex-wrap items-center gap-3 border-b border-line bg-[linear-gradient(180deg,#FBFDFB,#F6FAF7)] px-5 py-3.5">
                    <div class="flex flex-col">
                        <button class="text-faint hover:text-ink disabled:opacity-30" :disabled="mi === 0" :aria-label="t('menu.move_up')" @click="move(mains, mi, -1, 'categories')"><Icon name="chevron-up" :size="17" /></button>
                        <button class="text-faint hover:text-ink disabled:opacity-30" :disabled="mi === mains.length - 1" :aria-label="t('menu.move_down')" @click="move(mains, mi, 1, 'categories')"><Icon name="chevron-down" :size="17" /></button>
                    </div>
                    <h2 class="flex-1 text-[20px] font-bold tracking-[-0.01em]">
                        {{ main.name }}
                        <span v-if="!main.is_active" class="chip-neutral ml-1 align-middle">{{ t('menu.inactive') }}</span>
                    </h2>
                    <button class="btn-ghost btn-sm" @click="openCategory(null, main.id)"><Icon name="plus" :size="16" />{{ t('menu.add_sub') }}</button>
                    <Link :href="route('restaurant.items.create', { category: main.id })" class="btn-ghost btn-sm"><Icon name="plus" :size="16" />{{ t('menu.add_dish') }}</Link>
                    <button class="btn-icon btn-ghost btn-sm" :aria-label="t('common.edit')" @click="openCategory(main)"><Icon name="edit" :size="17" /></button>
                    <button class="btn-icon btn-ghost btn-sm" :aria-label="t('common.delete')" @click="confirm = { url: route('restaurant.categories.destroy', main.id) }"><Icon name="trash" :size="17" /></button>
                </header>

                <template v-for="group in [main, ...childrenOf(main.id)]" :key="group.id">
                    <div v-if="group.parent_id" class="flex items-center gap-2 border-t border-line bg-canvas px-5 py-2">
                        <div class="flex">
                            <button class="text-faint hover:text-ink disabled:opacity-30" :disabled="childrenOf(main.id)[0].id === group.id" :aria-label="t('menu.move_up')" @click="move(childrenOf(main.id), childrenOf(main.id).indexOf(group), -1, 'categories')"><Icon name="chevron-up" :size="16" /></button>
                            <button class="text-faint hover:text-ink disabled:opacity-30" :disabled="childrenOf(main.id).at(-1).id === group.id" :aria-label="t('menu.move_down')" @click="move(childrenOf(main.id), childrenOf(main.id).indexOf(group), 1, 'categories')"><Icon name="chevron-down" :size="16" /></button>
                        </div>
                        <h3 class="flex-1 text-[16.5px] font-semibold text-ink-2">
                            {{ group.name }}
                            <span v-if="!group.is_active" class="chip-neutral ml-1">{{ t('menu.inactive') }}</span>
                        </h3>
                        <Link :href="route('restaurant.items.create', { category: group.id })" class="btn-ghost btn-sm"><Icon name="plus" :size="15" />{{ t('menu.add_dish') }}</Link>
                        <button class="btn-icon btn-ghost btn-sm" :aria-label="t('common.edit')" @click="openCategory(group)"><Icon name="edit" :size="16" /></button>
                        <button class="btn-icon btn-ghost btn-sm" :aria-label="t('common.delete')" @click="confirm = { url: route('restaurant.categories.destroy', group.id) }"><Icon name="trash" :size="16" /></button>
                    </div>

                    <p v-if="!itemsOf(group.id).length && (group.parent_id || !childrenOf(main.id).length)" class="border-t border-line-2 px-5 py-4 text-[15.5px] text-muted">{{ t('menu.category_empty') }}</p>

                    <div v-for="(item, ii) in itemsOf(group.id)" :key="item.id" class="flex items-center gap-3 border-t border-line-2 px-5 py-2.5 hover:bg-canvas/50">
                        <div class="flex flex-col">
                            <button class="text-faint hover:text-ink disabled:opacity-30" :disabled="ii === 0" :aria-label="t('menu.move_up')" @click="move(itemsOf(group.id), ii, -1, 'items')"><Icon name="chevron-up" :size="15" /></button>
                            <button class="text-faint hover:text-ink disabled:opacity-30" :disabled="ii === itemsOf(group.id).length - 1" :aria-label="t('menu.move_down')" @click="move(itemsOf(group.id), ii, 1, 'items')"><Icon name="chevron-down" :size="15" /></button>
                        </div>
                        <div class="grid size-12 shrink-0 place-items-center overflow-hidden rounded-[10px] bg-canvas-2 text-faint">
                            <img v-if="item.image_url" :src="item.image_url" alt="" class="size-full object-cover" />
                            <Icon v-else name="utensils" :size="19" />
                        </div>
                        <Link :href="route('restaurant.items.edit', item.id)" class="min-w-0 flex-1">
                            <p :class="['truncate font-semibold hover:underline', !item.is_available && 'text-muted']">{{ item.name }}</p>
                            <p class="flex flex-wrap items-center gap-1.5 text-[14.5px] text-muted">
                                <span class="num">{{ item.energy_kcal }} {{ t('menu.kcal_serving') }}</span>
                                <span v-if="item.allergens.length">· {{ item.allergens.map((a) => vocabulary.allergens[a]).join(', ') }}</span>
                            </p>
                        </Link>
                        <span v-if="item.is_featured" class="chip-brand">{{ t('menu.featured') }}</span>
                        <span v-if="item.energy_warning" class="chip bg-zy-50 text-zy"><Icon name="alert" :size="14" />{{ t('menu.energy_warning') }}</span>
                        <span v-if="!item.has_english" class="chip-neutral">{{ t('menu.missing_en') }}</span>
                        <span v-if="!item.is_available" class="chip-neutral">{{ t('menu.hidden') }}</span>
                        <span class="num w-24 text-right font-semibold">{{ money(item.price, currency, locale) }}</span>
                        <button class="btn-icon btn-ghost btn-sm" :title="item.is_available ? t('menu.hide') : t('menu.show')" @click="toggle(item)"><Icon :name="item.is_available ? 'eye' : 'lock'" :size="17" /></button>
                    </div>
                </template>
            </section>
        </div>

        <Drawer :show="drawer" :title="editing ? t('menu.category_edit') : t('menu.category_new')" @close="drawer = false">
            <form id="cform" class="space-y-5" @submit.prevent="saveCategory">
                <TranslatableInput v-model="form.name" :label="t('menu.category_name')" field="name" :errors="form.errors" required :maxlength="80" :placeholder="{ tr: 'Çorbalar', en: 'Soups' }" />
                <TranslatableInput v-model="form.description" :label="t('menu.category_desc')" field="description" :errors="form.errors" textarea :rows="2" :maxlength="300" />
                <Field v-if="!editing || !childrenOf(editing.id).length" :label="t('menu.category_parent')" :error="form.errors.parent_id">
                    <select v-model="form.parent_id" class="input">
                        <option :value="null">{{ t('menu.category_main') }}</option>
                        <option v-for="c in parentOptions" :key="c.id" :value="c.id">{{ c.name }}</option>
                    </select>
                </Field>
                <label class="flex items-center gap-2.5 text-[16px] font-medium text-ink-2">
                    <input v-model="form.is_active" type="checkbox" class="size-5 accent-[#2E8B57]" />{{ t('menu.category_active') }}
                </label>
            </form>
            <template #footer>
                <button class="btn-secondary" @click="drawer = false">{{ t('common.cancel') }}</button>
                <button form="cform" class="btn-primary" :disabled="form.processing">{{ t('common.save') }}</button>
            </template>
        </Drawer>

        <ConfirmDialog :show="!!confirm" :title="t('menu.delete_category')" :message="t('menu.delete_category_text')" :confirm-label="t('common.delete')" danger :busy="busy" @close="confirm = null" @confirm="runConfirm" />
    </AppLayout>
</template>
