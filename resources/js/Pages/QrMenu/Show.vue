<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import QrMenuLayout from '@/Layouts/QrMenuLayout.vue';
import Icon from '@/Components/Icon.vue';
import NutritionLabel from '@/Components/NutritionLabel.vue';
import { useT } from '@/lib/i18n';
import { formatAmount, money, riPercent, sumPlate } from '@/lib/nutrition';
import { date } from '@/lib/format';

const props = defineProps({ token: String, locale: String, menu: Object, patient: Object, staffSignedIn: Boolean, appLinks: Object, rules: Object });
const { t } = useT();
const page = usePage();

const r = computed(() => props.menu.restaurant);
const itemsById = computed(() => Object.fromEntries(props.menu.items.map((i) => [i.id, i])));
const nrv = computed(() => Object.fromEntries(props.menu.catalogue.map((n) => [n.code, n.nrv])));
const MEALS = ['breakfast', 'lunch', 'dinner', 'snack'];

/* ------------------------------------------------------------------ filters */
const search = ref('');
const showFilters = ref(false);
const f = reactive({ exclude: [], tags: [], maxKcal: '', proteinRich: false, lowSalt: false, fitsMe: false });
const activeFilters = computed(() => f.exclude.length + f.tags.length + (f.maxKcal ? 1 : 0) + f.proteinRich + f.lowSalt + f.fitsMe);
const clearFilters = () => Object.assign(f, { exclude: [], tags: [], maxKcal: '', proteinRich: false, lowSalt: false, fitsMe: false });
const toggleIn = (list, v) => (list.includes(v) ? list.splice(list.indexOf(v), 1) : list.push(v));

const lower = (s) => (s ?? '').toLocaleLowerCase(props.locale === 'tr' ? 'tr-TR' : 'en-GB');
function visible(item) {
    const n = item.nutrition;
    if (search.value && ![item.name, item.description, item.contents].some((s) => lower(s).includes(lower(search.value)))) return false;
    if (f.exclude.some((a) => item.allergens.includes(a))) return false;
    if (f.tags.some((tag) => !item.tags.includes(tag))) return false;
    if (f.maxKcal && n.energy_kcal > Number(f.maxKcal)) return false;
    if (f.proteinRich && !(n.energy_kcal > 0 && (n.protein_g * 4) / n.energy_kcal >= props.rules.filters.protein_energy_share)) return false;
    if (f.lowSalt && !(n.serving_g > 0 && (n.salt_g * 100) / n.serving_g <= props.rules.filters.low_salt_g_per_100g)) return false;
    if (f.fitsMe && (item.zone?.zone !== 'green' || item.allergy_alert?.length)) return false;
    return true;
}
const sections = computed(() => props.menu.categories
    .map((main) => ({
        ...main,
        visibleItems: main.items.map((id) => itemsById.value[id]).filter(visible),
        children: main.children.map((c) => ({ ...c, visibleItems: c.items.map((id) => itemsById.value[id]).filter(visible) })).filter((c) => c.visibleItems.length),
    }))
    .filter((s) => s.visibleItems.length || s.children.length));
const featured = computed(() => (activeFilters.value || search.value ? [] : props.menu.items.filter((i) => i.is_featured)));

/* --------------------------------------------------------- category scroll */
const activeSection = ref(null);
const jump = (id) => document.getElementById(`cat-${id}`)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
let observer;
onMounted(() => {
    observer = new IntersectionObserver((entries) => entries.forEach((e) => e.isIntersecting && (activeSection.value = Number(e.target.dataset.id))), { rootMargin: '-120px 0px -70% 0px' });
    document.querySelectorAll('[data-section]').forEach((el) => observer.observe(el));
});
onBeforeUnmount(() => observer?.disconnect());

/* ------------------------------------------------------------- dish sheet */
const open = ref(null);
const openDish = (item) => (open.value = item);

/* --------------------------------------------------------------- my plate */
const storageKey = `nc.plate.${props.token}`;
const plate = ref([]);
onMounted(() => {
    try {
        plate.value = JSON.parse(localStorage.getItem(storageKey) || '[]').filter((l) => itemsById.value[l.id]);
    } catch { plate.value = []; }
});
watch(plate, (v) => localStorage.setItem(storageKey, JSON.stringify(v)), { deep: true });

const qtyOf = (id) => plate.value.find((l) => l.id === id)?.qty ?? 0;
function add(item, step = 1) {
    const line = plate.value.find((l) => l.id === item.id);
    if (line) line.qty = Math.min(10, line.qty + step);
    else plate.value.push({ id: item.id, qty: 1 });
}
function decrease(id) {
    const line = plate.value.find((l) => l.id === id);
    if (!line) return;
    line.qty = Math.round((line.qty - 0.5) * 2) / 2;
    if (line.qty < 0.5) plate.value = plate.value.filter((l) => l.id !== id);
}
const increase = (id) => add(itemsById.value[id], 0.5);
const plateLines = computed(() => plate.value.map((l) => ({ item: itemsById.value[l.id], qty: l.qty })).filter((l) => l.item));
const totals = computed(() => sumPlate(plateLines.value.map((l) => ({ nutrition: l.item.nutrition, quantity: l.qty }))));
const plateOpen = ref(false);
const plateBars = computed(() => [
    ['ENERC_KCAL', t('item.energy'), totals.value.energy_kcal, 'kcal'],
    ['FAT', t('item.fat'), totals.value.fat_g, 'g'],
    ['FASAT', t('item.saturates'), totals.value.saturates_g, 'g'],
    ['CHOAVL', t('item.carbs'), totals.value.carbs_g, 'g'],
    ['SUGAR', t('item.sugars'), totals.value.sugars_g, 'g'],
    ['PROCNT', t('item.protein'), totals.value.protein_g, 'g'],
    ['NACL', t('item.salt'), totals.value.salt_g, 'g'],
].map(([code, label, value, unit]) => ({ code, label, value, unit, pct: riPercent(value, nrv.value[code]) })));

/* ------------------------------------------- personal: meal, preview, log */
const mealType = ref(props.menu.meal_type ?? 'lunch');
const setMeal = (m) => router.get(route('qr-menu.show', props.token), { meal: m }, { preserveScroll: true, preserveState: true, only: ['menu'], onSuccess: () => (mealType.value = m) });
const preview = ref(null);
let previewTimer;
watch([plate, mealType], () => {
    if (!props.patient) return;
    clearTimeout(previewTimer);
    if (!plate.value.length) return (preview.value = null);
    previewTimer = setTimeout(async () => {
        try {
            const { data } = await axios.post(route('qr-menu.preview', props.token), { meal_type: mealType.value, items: plate.value.map((l) => ({ menu_item_id: l.id, quantity: l.qty })) });
            preview.value = data.data.zone;
        } catch { preview.value = null; }
    }, 350);
}, { deep: true, immediate: true });

const logging = ref(false);
function logMeal() {
    logging.value = true;
    router.post(route('qr-menu.meals.store', props.token), { meal_type: mealType.value, items: plate.value.map((l) => ({ menu_item_id: l.id, quantity: l.qty })) }, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => { plate.value = []; },
        onFinish: () => (logging.value = false),
    });
}
const logged = computed(() => page.props.flash?.meal);

const zoneStyle = { green: 'bg-zg-50 text-zg', yellow: 'bg-zy-50 text-zy', red: 'bg-zr-50 text-zr' };
const zoneDot = { green: 'bg-zg', yellow: 'bg-zy', red: 'bg-zr' };
const allergenNames = (codes) => codes.map((c) => props.menu.vocabulary.allergens[c]).join(', ');
</script>

<template>
    <QrMenuLayout :title="r.name">
        <template #header>
            <header class="relative">
                <div class="h-44 overflow-hidden bg-[image:var(--gradient-brand)] sm:h-56">
                    <img v-if="r.cover_url" :src="r.cover_url" alt="" class="size-full object-cover" />
                </div>
                <div class="mx-auto -mt-12 max-w-[880px] px-4">
                    <div class="card relative p-5">
                        <div class="flex items-start gap-4">
                            <div class="-mt-12 grid size-20 shrink-0 place-items-center overflow-hidden rounded-[20px] border-4 border-surface bg-surface text-brand shadow-[var(--shadow-pop)]">
                                <img v-if="r.logo_url" :src="r.logo_url" :alt="r.name" class="size-full object-cover" />
                                <Icon v-else name="utensils" :size="30" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <h1 class="text-[25px] font-bold leading-tight tracking-[-0.02em]">{{ r.name }}</h1>
                                <p class="text-[15.5px] text-muted">{{ [r.cuisine, r.city].filter(Boolean).join(' · ') }}</p>
                            </div>
                        </div>
                        <p v-if="r.description" class="mt-3 text-[15.5px] leading-relaxed text-ink-2">{{ r.description }}</p>
                        <p v-if="r.opening_hours" class="mt-2 flex items-center gap-1.5 text-[15px] text-muted"><Icon name="clock" :size="16" />{{ r.opening_hours }}</p>

                        <!-- Patient / sign-in strip -->
                        <div v-if="patient" class="mt-4 rounded-[14px] border border-brand/15 bg-brand-50 p-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="font-semibold text-brand">{{ t('pub.signed_in_as', { name: patient.first_name }) }}</p>
                                <div class="flex gap-1">
                                    <Link :href="route('qr-menu.home')" class="btn-ghost btn-sm">{{ t('pub.my_meals') }}</Link>
                                    <Link :href="route('qr-menu.logout')" method="post" as="button" :data="{ menu: token }" class="btn-ghost btn-sm">{{ t('pub.sign_out') }}</Link>
                                </div>
                            </div>
                            <div class="mt-2 flex flex-wrap items-center gap-2">
                                <span class="text-[14.5px] font-semibold text-ink-2">{{ t('pub.meal') }}:</span>
                                <button v-for="m in MEALS" :key="m" :aria-pressed="mealType === m" :class="['h-9 rounded-full border px-3 text-[14.5px] font-semibold transition-colors', mealType === m ? 'border-transparent bg-brand text-white' : 'border-line bg-surface text-ink-2']" @click="setMeal(m)">{{ t('pub.meal_' + m) }}</button>
                            </div>
                        </div>
                        <p v-else-if="staffSignedIn" class="mt-4 rounded-[12px] bg-canvas p-3 text-[14.5px] text-muted">{{ t('pub.staff_note') }}</p>
                        <div v-else class="mt-4 flex flex-col gap-3 rounded-[14px] border border-line bg-canvas p-3 sm:flex-row sm:items-center">
                            <p class="min-w-0 flex-1 text-[14.5px] text-ink-2">{{ t('pub.sign_in_hint') }}</p>
                            <Link :href="route('qr-menu.login', { menu: token })" class="btn-primary btn-sm shrink-0"><Icon name="log-in" :size="16" />{{ t('pub.sign_in') }}</Link>
                        </div>
                    </div>
                </div>
            </header>
        </template>

        <main class="mx-auto max-w-[880px] px-4 pb-32 pt-4">
            <!-- Search, filters and category chips -->
            <div class="sticky top-0 z-20 -mx-4 bg-canvas/95 px-4 pb-2 pt-3 backdrop-blur">
                <div class="flex gap-2">
                    <div class="relative flex-1">
                        <Icon name="search" :size="18" class="absolute left-4 top-1/2 -translate-y-1/2 text-faint" />
                        <input v-model="search" type="search" class="input h-11 pl-11" :placeholder="t('pub.search')" />
                    </div>
                    <button :class="['btn-secondary h-11', activeFilters && '!border-brand text-brand']" @click="showFilters = !showFilters">
                        <Icon name="filter" :size="18" />{{ t('pub.filters') }}<span v-if="activeFilters" class="pill-count !bg-brand !text-white">{{ activeFilters }}</span>
                    </button>
                </div>
                <nav class="scrollbar-thin -mx-1 mt-2 flex gap-1.5 overflow-x-auto px-1 pb-1">
                    <button v-for="s in sections" :key="s.id" :class="['h-9 shrink-0 rounded-full border px-3.5 text-[14.5px] font-semibold transition-colors', activeSection === s.id ? 'border-transparent bg-ink text-white' : 'border-line bg-surface text-ink-2']" @click="jump(s.id)">{{ s.name }}</button>
                </nav>
            </div>

            <div v-if="showFilters" class="card rise mb-4 space-y-4 p-4">
                <div>
                    <p class="label">{{ t('pub.exclude') }}</p>
                    <div class="flex flex-wrap gap-1.5">
                        <button v-for="(label, code) in menu.vocabulary.allergens" :key="code" :class="['h-9 rounded-full border px-3 text-[14px] font-semibold', f.exclude.includes(code) ? 'border-zr bg-zr-50 text-zr' : 'border-line bg-surface text-ink-2']" @click="toggleIn(f.exclude, code)">{{ label }}</button>
                    </div>
                </div>
                <div>
                    <p class="label">{{ t('pub.diet') }}</p>
                    <div class="flex flex-wrap gap-1.5">
                        <button v-for="(label, code) in menu.vocabulary.tags" :key="code" :class="['h-9 rounded-full border px-3 text-[14px] font-semibold', f.tags.includes(code) ? 'border-transparent bg-brand text-white' : 'border-line bg-surface text-ink-2']" @click="toggleIn(f.tags, code)">{{ label }}</button>
                    </div>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <label class="block">
                        <span class="label">{{ t('pub.max_kcal') }}</span>
                        <select v-model="f.maxKcal" class="input h-11"><option value="">{{ t('pub.any') }}</option><option v-for="k in [300, 500, 700, 900]" :key="k" :value="k">≤ {{ k }} kcal</option></select>
                    </label>
                    <div class="space-y-2 pt-1">
                        <label class="flex items-start gap-2.5 text-[15.5px]"><input v-model="f.proteinRich" type="checkbox" class="mt-1 size-5 accent-[#2E8B57]" /><span><span class="font-semibold">{{ t('pub.protein_rich') }}</span><span class="block text-[13.5px] text-muted">{{ t('pub.protein_rich_hint') }}</span></span></label>
                        <label class="flex items-start gap-2.5 text-[15.5px]"><input v-model="f.lowSalt" type="checkbox" class="mt-1 size-5 accent-[#2E8B57]" /><span><span class="font-semibold">{{ t('pub.low_salt') }}</span><span class="block text-[13.5px] text-muted">{{ t('pub.low_salt_hint') }}</span></span></label>
                        <label v-if="patient" class="flex items-start gap-2.5 text-[15.5px]"><input v-model="f.fitsMe" type="checkbox" class="mt-1 size-5 accent-[#2E8B57]" /><span class="font-semibold">{{ t('pub.fits_me') }}</span></label>
                    </div>
                </div>
                <button v-if="activeFilters" class="btn-ghost btn-sm" @click="clearFilters">{{ t('pub.clear') }}</button>
            </div>

            <!-- Featured -->
            <section v-if="featured.length" class="mb-6">
                <h2 class="mb-2 text-[18px] font-bold">{{ t('pub.featured') }}</h2>
                <div class="scrollbar-thin -mx-4 flex gap-3 overflow-x-auto px-4 pb-2">
                    <button v-for="item in featured" :key="item.id" class="card w-56 shrink-0 overflow-hidden text-left" @click="openDish(item)">
                        <div v-if="item.image_url" class="h-28 bg-canvas-2"><img :src="item.image_url" alt="" class="size-full object-cover" /></div>
                        <div class="p-3">
                            <p class="truncate font-semibold">{{ item.name }}</p>
                            <p class="num text-[14px] text-muted">{{ item.nutrition.energy_kcal }} kcal · {{ money(item.price, r.currency, locale) }}</p>
                        </div>
                    </button>
                </div>
            </section>

            <p v-if="!sections.length" class="card p-10 text-center text-muted">{{ t('pub.no_results') }}</p>

            <!-- Menu sections -->
            <section v-for="s in sections" :id="`cat-${s.id}`" :key="s.id" data-section :data-id="s.id" class="mb-7 scroll-mt-32">
                <h2 class="text-[22px] font-bold tracking-[-0.02em]">{{ s.name }}</h2>
                <p v-if="s.description" class="text-[15px] text-muted">{{ s.description }}</p>
                <template v-for="group in [{ id: s.id, visibleItems: s.visibleItems }, ...s.children]" :key="group.id">
                    <h3 v-if="group.name" class="mb-1 mt-4 text-[17px] font-semibold text-ink-2">{{ group.name }}</h3>
                    <div class="mt-2 space-y-2.5">
                        <article v-for="item in group.visibleItems" :key="item.id" class="card card-hover flex cursor-pointer gap-3 p-3" @click="openDish(item)">
                            <div class="grid size-24 shrink-0 place-items-center overflow-hidden rounded-[14px] bg-canvas-2 text-faint">
                                <img v-if="item.image_url" :src="item.image_url" :alt="item.name" loading="lazy" class="size-full object-cover" />
                                <Icon v-else name="utensils" :size="24" />
                            </div>
                            <div class="flex min-w-0 flex-1 flex-col">
                                <div class="flex items-start justify-between gap-2">
                                    <p class="font-semibold leading-snug">{{ item.name }}</p>
                                    <p v-if="item.price !== null" class="num shrink-0 font-bold">{{ money(item.price, r.currency, locale) }}</p>
                                </div>
                                <p v-if="item.description" class="line-clamp-2 text-[14.5px] leading-snug text-muted">{{ item.description }}</p>
                                <div class="mt-auto flex flex-wrap items-center gap-1.5 pt-1.5">
                                    <span class="num chip-neutral">{{ item.nutrition.energy_kcal }} kcal</span>
                                    <span v-if="item.zone" :class="['chip', zoneStyle[item.zone.zone]]"><span :class="['dot', zoneDot[item.zone.zone]]" />{{ t('pub.zone_' + item.zone.zone) }}</span>
                                    <span v-if="item.allergy_alert?.length" class="chip bg-zr-50 text-zr"><Icon name="alert" :size="13" />{{ allergenNames(item.allergy_alert) }}</span>
                                    <span v-for="tag in item.tags" :key="tag" class="chip-brand">{{ menu.vocabulary.tags[tag] }}</span>
                                    <button class="ml-auto grid size-9 place-items-center rounded-full bg-[image:var(--gradient-brand)] text-white shadow-[0_6px_14px_-8px_rgb(20_83_45/0.8)]" :aria-label="t('pub.add')" @click.stop="add(item)">
                                        <span v-if="qtyOf(item.id)" class="num text-[14px] font-bold">{{ qtyOf(item.id) }}</span>
                                        <Icon v-else name="plus" :size="18" :stroke="2.4" />
                                    </button>
                                </div>
                            </div>
                        </article>
                    </div>
                </template>
            </section>

            <footer class="mt-10 space-y-3 border-t border-line pt-5 text-[14px] leading-relaxed text-muted">
                <p>{{ t('pub.disclaimer') }}</p>
                <div v-if="Object.keys(appLinks ?? {}).length" class="flex flex-wrap gap-2">
                    <a v-for="(url, store) in appLinks" :key="store" :href="url" class="btn-secondary btn-sm" rel="noopener"><Icon name="leaf" :size="16" />{{ t('pub.open_app') }} · {{ store === 'ios' ? 'iOS' : 'Android' }}</a>
                </div>
            </footer>
        </main>

        <!-- Plate bar -->
        <div v-if="plateLines.length || logged" class="fixed inset-x-0 bottom-0 z-30 p-3">
            <button class="mx-auto flex w-full max-w-[880px] items-center gap-3 rounded-[18px] bg-ink px-4 py-3 text-white shadow-[var(--shadow-pop)]" @click="plateOpen = true">
                <span class="grid size-10 place-items-center rounded-full bg-white/15"><Icon name="utensils" :size="19" /></span>
                <span class="flex-1 text-left">
                    <span class="block font-semibold">{{ t('pub.plate') }} · {{ plateLines.length }}</span>
                    <span class="num block text-[14px] text-white/70">{{ formatAmount('', totals.energy_kcal, 'kcal', locale) }} kcal · {{ riPercent(totals.energy_kcal, nrv.ENERC_KCAL) ?? 0 }}% {{ t('pub.of_daily') }}</span>
                </span>
                <span v-if="preview" :class="['chip', zoneStyle[preview.zone]]"><span :class="['dot', zoneDot[preview.zone]]" />{{ t('pub.zone_' + preview.zone) }}</span>
                <Icon name="chevron-up" :size="20" />
            </button>
        </div>

        <!-- Sheets -->
        <Teleport to="body">
            <Transition enter-active-class="transition duration-200" enter-from-class="opacity-0" leave-active-class="transition duration-150" leave-to-class="opacity-0">
                <div v-if="open || plateOpen" class="fixed inset-0 z-40 bg-forest/30 backdrop-blur-[2px]" @click="open = null; plateOpen = false" />
            </Transition>

            <!-- Dish -->
            <Transition enter-active-class="transition duration-300 ease-[var(--ease-out-soft)]" enter-from-class="translate-y-full" leave-active-class="transition duration-200" leave-to-class="translate-y-full">
                <section v-if="open" role="dialog" aria-modal="true" :aria-label="open.name" class="fixed inset-x-0 bottom-0 z-50 mx-auto max-h-[92vh] max-w-[720px] overflow-y-auto rounded-t-[24px] bg-surface pb-6 shadow-[var(--shadow-drawer)]">
                    <div v-if="open.image_url" class="h-56 overflow-hidden rounded-t-[24px]"><img :src="open.image_url" :alt="open.name" class="size-full object-cover" /></div>
                    <button class="absolute right-3 top-3 grid size-10 place-items-center rounded-full bg-surface/90 shadow" :aria-label="t('common.close')" @click="open = null"><Icon name="x" :size="20" /></button>
                    <div class="space-y-4 px-5 pt-5">
                        <div>
                            <div :class="['flex items-start justify-between gap-3', !open.image_url && 'pr-12']">
                                <h2 class="text-[22px] font-bold leading-tight">{{ open.name }}</h2>
                                <p v-if="open.price !== null" class="num shrink-0 text-[19px] font-bold">{{ money(open.price, r.currency, locale) }}</p>
                            </div>
                            <p class="num text-[15px] text-muted">{{ open.serving_label ? open.serving_label + ' · ' : '' }}{{ formatAmount('', open.nutrition.serving_g, 'kcal', locale) }} g · {{ open.nutrition.energy_kcal }} kcal</p>
                            <p v-if="open.description" class="mt-2 text-[15.5px] leading-relaxed text-ink-2">{{ open.description }}</p>
                        </div>

                        <div v-if="open.zone" :class="['rounded-[14px] p-3', zoneStyle[open.zone.zone]]">
                            <p class="font-semibold"><span :class="['dot mr-1.5', zoneDot[open.zone.zone]]" />{{ t('pub.zone_' + open.zone.zone) }} <span class="font-normal">· {{ t('pub.zone_for', { meal: t('pub.meal_' + mealType).toLocaleLowerCase(locale) }) }}</span></p>
                            <ul class="mt-1 list-disc pl-5 text-[14.5px] text-ink-2"><li v-for="reason in open.zone.reasons" :key="reason">{{ reason }}</li></ul>
                        </div>
                        <p v-if="open.allergy_alert?.length" class="flex items-start gap-2 rounded-[14px] border border-zr/30 bg-zr-50 p-3 font-semibold text-zr"><Icon name="alert" :size="19" class="mt-0.5" />{{ t('pub.allergy_alert', { list: allergenNames(open.allergy_alert) }) }}</p>

                        <div v-if="open.contents"><p class="eyebrow">{{ t('pub.contents') }}</p><p class="text-[15.5px]">{{ open.contents }}</p></div>
                        <div>
                            <p class="eyebrow">{{ t('pub.allergens') }}</p>
                            <div v-if="open.allergens.length" class="mt-1 flex flex-wrap gap-1.5"><span v-for="a in open.allergens" :key="a" class="chip bg-zy-50 text-zy">{{ menu.vocabulary.allergens[a] }}</span></div>
                            <p v-else-if="open.allergen_free" class="text-[15.5px]">{{ t('pub.allergen_free') }}</p>
                        </div>

                        <NutritionLabel :nutrition="open.nutrition" :catalogue="menu.catalogue" :locale="locale" :significant-share="rules.significant_nrv_share" />
                        <p class="text-[13.5px] text-muted">
                            {{ t('pub.declared_by', { date: date(open.source.updated_at) }) }} · {{ menu.vocabulary.sources[open.source.type] }}<template v-if="open.source.reference"> ({{ open.source.reference }})</template>
                        </p>

                        <button class="btn-primary h-12 w-full text-[17px]" @click="add(open); open = null">
                            <Icon name="plus" :size="19" />{{ qtyOf(open.id) ? t('pub.added') + ' · ' + qtyOf(open.id) : t('pub.add') }}
                        </button>
                    </div>
                </section>
            </Transition>

            <!-- Plate -->
            <Transition enter-active-class="transition duration-300 ease-[var(--ease-out-soft)]" enter-from-class="translate-y-full" leave-active-class="transition duration-200" leave-to-class="translate-y-full">
                <section v-if="plateOpen" role="dialog" aria-modal="true" :aria-label="t('pub.plate')" class="fixed inset-x-0 bottom-0 z-50 mx-auto max-h-[92vh] max-w-[720px] overflow-y-auto rounded-t-[24px] bg-surface p-5 shadow-[var(--shadow-drawer)]">
                    <div class="mb-3 flex items-center justify-between">
                        <h2 class="text-[21px] font-bold">{{ t('pub.plate') }}</h2>
                        <button class="grid size-10 place-items-center rounded-full hover:bg-canvas-2" :aria-label="t('common.close')" @click="plateOpen = false"><Icon name="x" :size="20" /></button>
                    </div>

                    <div v-if="logged" :class="['mb-4 rounded-[14px] p-3.5', zoneStyle[logged.zone]]">
                        <p class="font-semibold"><span :class="['dot mr-1.5', zoneDot[logged.zone]]" />{{ t('pub.logged_zone') }} · {{ t('pub.zone_' + logged.zone) }}</p>
                        <p class="text-[14.5px] text-ink-2">{{ logged.title }} · <span class="num">{{ logged.calories }} kcal</span></p>
                    </div>

                    <p v-if="!plateLines.length" class="py-6 text-center text-muted">{{ t('pub.plate_empty') }}</p>
                    <ul v-else class="divide-y divide-line">
                        <li v-for="l in plateLines" :key="l.item.id" class="flex items-center gap-3 py-2.5">
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-semibold">{{ l.item.name }}</p>
                                <p class="num text-[14px] text-muted">{{ Math.round(l.item.nutrition.energy_kcal * l.qty) }} kcal</p>
                            </div>
                            <div class="flex items-center gap-1 rounded-full border border-line p-0.5">
                                <button class="grid size-8 place-items-center rounded-full hover:bg-canvas-2" :aria-label="t('pub.remove')" @click="decrease(l.item.id)"><Icon name="minus" :size="16" /></button>
                                <span class="num w-8 text-center font-bold">{{ l.qty.toLocaleString(locale) }}</span>
                                <button class="grid size-8 place-items-center rounded-full hover:bg-canvas-2" :aria-label="t('pub.add')" @click="increase(l.item.id)"><Icon name="plus" :size="16" /></button>
                            </div>
                        </li>
                    </ul>

                    <div v-if="plateLines.length" class="mt-4 space-y-2.5 rounded-[14px] border border-line bg-canvas p-4">
                        <p class="text-[15px] font-semibold text-ink-2">{{ t('pub.plate_total') }}</p>
                        <div v-for="b in plateBars" :key="b.code">
                            <div class="flex justify-between text-[14.5px]">
                                <span>{{ b.label }}</span>
                                <span class="num font-semibold">{{ formatAmount(b.code, b.value, b.unit, locale) }} {{ b.unit }} <span class="font-normal text-muted">· {{ b.pct ?? 0 }}%</span></span>
                            </div>
                            <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-canvas-2"><div :class="['h-full rounded-full', (b.pct ?? 0) > 100 ? 'bg-zr' : (b.pct ?? 0) > 50 ? 'bg-zy' : 'bg-zg']" :style="{ width: Math.min(100, b.pct ?? 0) + '%' }" /></div>
                        </div>
                        <p class="pt-1 text-[13px] text-muted">{{ t('pub.ri_note') }}</p>
                    </div>

                    <div v-if="patient && plateLines.length" class="mt-4 space-y-3">
                        <div v-if="preview" :class="['rounded-[14px] p-3.5', zoneStyle[preview.zone]]">
                            <p class="font-semibold"><span :class="['dot mr-1.5', zoneDot[preview.zone]]" />{{ t('pub.plate_zone') }}: {{ t('pub.zone_' + preview.zone) }} <span class="font-normal">· {{ t('pub.zone_for', { meal: t('pub.meal_' + mealType).toLocaleLowerCase(locale) }) }}</span></p>
                            <ul class="mt-1 list-disc pl-5 text-[14.5px] text-ink-2"><li v-for="reason in preview.reasons" :key="reason">{{ reason }}</li></ul>
                        </div>
                        <button class="btn-primary h-12 w-full text-[17px]" :disabled="logging" @click="logMeal"><Icon name="check" :size="19" />{{ logging ? t('pub.logging') : t('pub.log') }}</button>
                    </div>
                    <p v-else-if="!patient && plateLines.length" class="mt-4 text-[14.5px] text-muted">
                        {{ t('pub.plate_hint') }}
                        <Link :href="route('qr-menu.login', { menu: token })" class="font-semibold text-brand hover:underline">{{ t('pub.sign_in') }}</Link>
                    </p>
                    <button v-if="plateLines.length" class="btn-ghost btn-sm mt-3" @click="plate = []">{{ t('pub.clear_plate') }}</button>
                </section>
            </Transition>
        </Teleport>
    </QrMenuLayout>
</template>
