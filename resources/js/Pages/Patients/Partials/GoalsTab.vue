<script setup>
import { computed, ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import Icon from '@/Components/Icon.vue';
import Field from '@/Components/Field.vue';
import FormSection from '@/Components/Form/FormSection.vue';
import UnitInput from '@/Components/Form/UnitInput.vue';
import { date, MEALS, num } from '@/lib/format';

const props = defineProps({ patient: Object, goal: Object, goalHistory: Array, proposal: Object });
const profile = props.patient.profile;

const g = props.goal ?? {};
const split = g.meal_split ?? { breakfast: 0.25, lunch: 0.35, dinner: 0.3, snack: 0.1 };
const form = useForm({
    calories: g.calories ?? 1800,
    protein_g: g.protein_g ?? 90,
    carbs_g: g.carbs_g ?? 200,
    fat_g: g.fat_g ?? 60,
    water_ml: g.water_ml ?? 2000,
    split_pct: Object.fromEntries(['breakfast', 'lunch', 'dinner', 'snack'].map((k) => [k, Math.round((split[k] ?? 0) * 100)])),
    weekly_weight_change_kg: g.weekly_weight_change_kg ?? -0.5,
    active_days_target: g.active_days_target ?? 4,
    weekly_compliance_target: g.weekly_compliance_target ?? 70,
    notes: '',
});

watch(() => props.proposal, (p) => {
    if (!p) return;
    Object.assign(form, { calories: p.calories, protein_g: p.protein_g, carbs_g: p.carbs_g, fat_g: p.fat_g, notes: 'Adjusted using the weight-trend recommendation.' });
}, { immediate: true });

/* Estimated daily energy need (Mifflin-St Jeor × activity), shown as a guide */
const ACTIVITY = { sedentary: 1.2, light: 1.375, moderate: 1.55, active: 1.725, very_active: 1.9 };
const maintenance = computed(() => {
    const s = profile.gender === 'male' ? 5 : profile.gender === 'female' ? -161 : -78;
    const bmr = 10 * profile.current_weight_kg + 6.25 * profile.height_cm - 5 * profile.age + s;
    return Math.round((bmr * (ACTIVITY[profile.activity_level] ?? 1.375)) / 10) * 10;
});

/* Daily targets */
const proteinPerKg = computed(() => (form.protein_g / profile.current_weight_kg).toFixed(1));
const DAILY = computed(() => [
    { key: 'calories', label: 'Calories', unit: 'kcal', step: 10, icon: 'flame', tint: 'bg-[#FDEBDD] text-[#C2571A]',
        hint: `Total energy for the whole day. Estimated need to keep weight: about ${num(maintenance.value)} kcal.` },
    { key: 'protein_g', label: 'Protein', unit: 'g', step: 1, icon: 'dumbbell', tint: 'bg-brand-50 text-brand',
        hint: `${proteinPerKg.value} g per kg of body weight. Meat, fish, eggs, yoghurt, legumes.` },
    { key: 'carbs_g', label: 'Carbohydrates', unit: 'g', step: 1, icon: 'leaf', tint: 'bg-[#FBF1DA] text-[#B07A12]',
        hint: 'Bread, rice, bulgur, pasta, fruit and sweets.' },
    { key: 'fat_g', label: 'Fat', unit: 'g', step: 1, icon: 'droplet', tint: 'bg-[#E7EEF9] text-[#3D6DB5]',
        hint: 'Olive oil, butter, nuts, cheese.' },
    { key: 'water_ml', label: 'Water', unit: 'ml', step: 100, icon: 'droplet', tint: 'bg-[#E3F4F7] text-[#1E8597]',
        hint: `About ${Math.round(form.water_ml / 250)} glasses (250 ml each).` },
]);

/* Where the calories come from */
const macroKcal = computed(() => 4 * form.protein_g + 4 * form.carbs_g + 9 * form.fat_g);
const macroGap = computed(() => (form.calories ? (macroKcal.value - form.calories) / form.calories : 0));
const macroStatus = computed(() => {
    const pct = Math.round(Math.abs(macroGap.value) * 100);
    if (pct <= 5) return { ok: true, cls: 'bg-zg-50 text-zg ring-zg/20', icon: 'check', text: `Protein, carbohydrates and fat add up to ${num(macroKcal.value)} kcal, which matches the daily calories.` };
    const dir = macroGap.value > 0 ? 'more' : 'less';
    if (pct <= 15) return { ok: true, cls: 'bg-zy-50 text-zy ring-zy/20', icon: 'alert', text: `They add up to ${num(macroKcal.value)} kcal, ${pct}% ${dir} than the daily calories. Acceptable, but worth checking.` };
    return { ok: false, cls: 'bg-zr-50 text-zr ring-zr/20', icon: 'alert', text: `They add up to ${num(macroKcal.value)} kcal, ${pct}% ${dir} than the daily calories. Adjust them to within 15% before saving.` };
});
const shares = computed(() => {
    const t = macroKcal.value || 1;
    return [
        { k: 'Protein', v: (4 * form.protein_g) / t, c: '#2E8B57' },
        { k: 'Carbohydrates', v: (4 * form.carbs_g) / t, c: '#E8B04B' },
        { k: 'Fat', v: (9 * form.fat_g) / t, c: '#5B8BD0' },
    ];
});

/* Calories per meal */
const MEAL_ICON = { breakfast: 'sun', lunch: 'utensils', dinner: 'moon', snack: 'apple' };
const splitSum = computed(() => Object.values(form.split_pct).reduce((a, b) => a + (+b || 0), 0));
const mealTargets = computed(() => Object.entries(form.split_pct).map(([m, p]) => ({
    m, p,
    kcal: Math.round((form.calories * p) / 100),
    protein: Math.round((form.protein_g * p) / 100),
    carbs: Math.round((form.carbs_g * p) / 100),
    fat: Math.round((form.fat_g * p) / 100),
})));

/* Weekly weight goal: direction + pace instead of a signed number */
const direction = ref(form.weekly_weight_change_kg < 0 ? 'lose' : form.weekly_weight_change_kg > 0 ? 'gain' : 'keep');
const pace = ref(Math.abs(form.weekly_weight_change_kg) || 0.5);
const WEIGHT_DIR = [
    { value: 'lose', label: 'Lose weight', icon: 'trending-down' },
    { value: 'keep', label: 'Keep weight', icon: 'target' },
    { value: 'gain', label: 'Gain weight', icon: 'trending-up' },
];
const PACES = { lose: [0.25, 0.5, 0.75, 1], gain: [0.1, 0.25, 0.5] };
watch([direction, pace], () => {
    if (direction.value === 'keep') form.weekly_weight_change_kg = 0;
    else {
        if (!PACES[direction.value].includes(pace.value)) pace.value = direction.value === 'lose' ? 0.5 : 0.25;
        form.weekly_weight_change_kg = direction.value === 'lose' ? -pace.value : pace.value;
    }
});

const canSave = computed(() => splitSum.value === 100 && macroStatus.value.ok && !form.processing);
const submit = () => form
    .transform((d) => ({ ...d, meal_split: Object.fromEntries(Object.entries(d.split_pct).map(([k, v]) => [k, (+v || 0) / 100])), split_pct: undefined }))
    .post(route('patients.goals.store', props.patient.id), { preserveScroll: true, onSuccess: () => form.defaults() });

const describeWeight = (v) => (v < 0 ? `Lose ${Math.abs(v)} kg a week` : v > 0 ? `Gain ${v} kg a week` : 'Keep weight stable');
</script>

<template>
    <div class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_380px]">
        <form class="space-y-5" @submit.prevent="submit">
            <div v-if="proposal" class="rise flex items-start gap-3.5 rounded-[16px] border border-brand/25 bg-[image:var(--gradient-brand-soft)] px-5 py-4 text-[16px] text-ink-2">
                <span class="grid size-10 shrink-0 place-items-center rounded-full bg-white text-brand ring-1 ring-brand-100"><Icon name="sparkles" :size="20" /></span>
                <p><span class="font-bold text-brand">Suggested targets loaded.</span> Calories and nutrients below were filled in from the weight-trend recommendation. Check them, then press "Save and Notify Patient".</p>
            </div>

            <!-- 1. Daily targets -->
            <FormSection step="1" title="Daily Targets" description="What the patient should eat and drink each day. These numbers appear in the patient's app.">
                <div class="stagger grid gap-4 sm:grid-cols-2">
                    <div v-for="d in DAILY" :key="d.key" :class="['rounded-[14px] border border-line bg-surface p-4 transition-shadow focus-within:border-sea focus-within:shadow-[0_0_0_4px_rgb(46_139_87/0.12)]', d.key === 'calories' && 'sm:col-span-2']">
                        <label :for="`goal-${d.key}`" class="mb-2.5 flex items-center gap-2.5 text-[16.5px] font-semibold text-ink">
                            <span :class="['grid size-9 place-items-center rounded-[10px]', d.tint]"><Icon :name="d.icon" :size="18" /></span>{{ d.label }}
                        </label>
                        <UnitInput :id="`goal-${d.key}`" v-model="form[d.key]" :unit="d.unit" :step="d.step" min="0" :invalid="!!form.errors[d.key]" />
                        <p v-if="form.errors[d.key]" class="error">{{ form.errors[d.key] }}</p>
                        <p v-else class="mt-2 text-[14.5px] leading-snug text-muted">{{ d.hint }}</p>
                    </div>
                </div>

                <div class="rounded-[14px] border border-line bg-canvas/50 p-4">
                    <p class="text-[16.5px] font-semibold text-ink">Where the Calories Come From</p>
                    <div class="mt-3 flex h-3.5 overflow-hidden rounded-full bg-canvas-2">
                        <div v-for="s in shares" :key="s.k" class="h-full transition-[width] duration-500" :style="{ width: s.v * 100 + '%', background: s.c }" />
                    </div>
                    <div class="mt-2.5 flex flex-wrap gap-x-5 gap-y-1 text-[15px] text-ink-2">
                        <span v-for="s in shares" :key="s.k" class="flex items-center gap-2"><span class="size-3 rounded-[4px]" :style="{ background: s.c }" />{{ s.k }} <span class="num font-bold">{{ Math.round(s.v * 100) }}%</span></span>
                    </div>
                    <p :class="['mt-3 flex items-start gap-2.5 rounded-[10px] px-3.5 py-2.5 text-[15px] font-medium ring-1', macroStatus.cls]">
                        <Icon :name="macroStatus.icon" :size="18" class="mt-0.5 shrink-0" />{{ macroStatus.text }}
                    </p>
                </div>
            </FormSection>

            <!-- 2. Calories per meal -->
            <FormSection step="2" title="Calories per Meal" description="How the day's calories are shared between meals. Each meal in the app turns green, yellow or red against its own target.">
                <template #aside>
                    <span :class="['chip h-9 shrink-0 px-3.5 text-[15px]', splitSum === 100 ? 'bg-zg-50 text-zg' : 'bg-zr-50 text-zr']">
                        <Icon :name="splitSum === 100 ? 'check' : 'alert'" :size="16" />Total {{ splitSum }}%
                    </span>
                </template>
                <div class="stagger space-y-3">
                    <div v-for="t in mealTargets" :key="t.m" class="grid items-center gap-4 rounded-[14px] border border-line p-4 lg:grid-cols-[160px_minmax(0,1fr)_210px]">
                        <p class="flex items-center gap-3 text-[17px] font-semibold">
                            <span class="grid size-10 place-items-center rounded-[11px] text-ink/75" :style="{ background: MEALS[t.m].tint + '45' }"><Icon :name="MEAL_ICON[t.m]" :size="19" /></span>{{ MEALS[t.m].label }}
                        </p>
                        <div class="flex items-center gap-3">
                            <input v-model.number="form.split_pct[t.m]" type="range" min="0" max="60" step="5" class="range flex-1" :style="{ '--p': (t.p / 60) * 100 + '%' }" :aria-label="`${MEALS[t.m].label} share`" />
                            <div class="relative w-[92px] shrink-0"><input v-model.number="form.split_pct[t.m]" type="number" min="0" max="100" class="input num h-11 pr-8 text-[16px] font-semibold" /><span class="absolute right-3 top-1/2 -translate-y-1/2 text-[15px] text-muted">%</span></div>
                        </div>
                        <div class="text-right">
                            <p class="num text-[20px] font-bold leading-tight">{{ num(t.kcal) }} <span class="text-[14.5px] font-medium text-muted">kcal</span></p>
                            <p class="num text-[13.5px] leading-snug text-muted">Protein {{ t.protein }} g · Carbs {{ t.carbs }} g<br />Fat {{ t.fat }} g</p>
                        </div>
                    </div>
                </div>
                <p v-if="splitSum !== 100" class="error flex items-center gap-2"><Icon name="alert" :size="17" />The four meals must add up to exactly 100%. They add up to {{ splitSum }}% now.</p>
                <p v-if="form.errors.meal_split" class="error">{{ form.errors.meal_split }}</p>
            </FormSection>

            <!-- 3. Weekly targets -->
            <FormSection step="3" title="Weekly Targets" description="Checked every week to see whether the plan is working.">
                <Field label="Weight goal" :error="form.errors.weekly_weight_change_kg">
                    <div class="grid grid-cols-3 gap-2">
                        <button v-for="o in WEIGHT_DIR" :key="o.value" type="button" :class="['pill h-12 justify-center rounded-[12px]', direction === o.value && 'pill-on']" @click="direction = o.value"><Icon :name="o.icon" :size="18" />{{ o.label }}</button>
                    </div>
                    <Transition enter-from-class="opacity-0 -translate-y-1" enter-active-class="transition duration-200">
                        <div v-if="direction !== 'keep'" class="mt-3 flex flex-wrap items-center gap-2">
                            <span class="mr-1 text-[15.5px] text-ink-2">How fast:</span>
                            <button v-for="v in PACES[direction]" :key="v" type="button" :class="['pill h-10 px-4 text-[15.5px]', pace === v && 'pill-on']" @click="pace = v">{{ v }} kg / week</button>
                            <span class="text-[14.5px] text-muted">{{ direction === 'lose' ? '0.5 kg a week is a safe, common pace.' : '0.25 kg a week limits fat gain.' }}</span>
                        </div>
                    </Transition>
                </Field>

                <Field label="Exercise days per week" :error="form.errors.active_days_target">
                    <div class="flex flex-wrap gap-2">
                        <button v-for="d in 8" :key="d" type="button" :class="['pill num size-12 justify-center rounded-[12px] px-0 text-[17px]', form.active_days_target === d - 1 && 'pill-on']" @click="form.active_days_target = d - 1">{{ d - 1 }}</button>
                    </div>
                    <p class="hint">Days with at least 20 minutes of walking, sport or other activity.</p>
                </Field>

                <Field label="Meals on target" :error="form.errors.weekly_compliance_target">
                    <div class="rounded-[14px] border border-line p-4">
                        <p class="text-[16px] text-ink-2">At least <span class="num text-[22px] font-bold text-brand">{{ form.weekly_compliance_target }}%</span> of the week's meals should be green.</p>
                        <input v-model.number="form.weekly_compliance_target" type="range" min="10" max="100" step="5" class="range mt-3 w-full" :style="{ '--p': ((form.weekly_compliance_target - 10) / 90) * 100 + '%' }" aria-label="Meals on target" />
                        <div class="mt-1 flex justify-between text-[13.5px] text-muted"><span>10% · relaxed</span><span>70% · typical</span><span>100% · strict</span></div>
                    </div>
                </Field>

                <Field label="Reason for this change" optional :error="form.errors.notes" hint="Saved in the goal history so you can see later why the plan changed.">
                    <textarea v-model="form.notes" rows="2" class="input" placeholder="e.g. Weight loss has slowed; lowering dinner calories." />
                </Field>
            </FormSection>

            <div class="sticky bottom-4 z-10 flex flex-wrap items-center justify-between gap-3 rounded-[16px] border border-line bg-surface/95 px-5 py-4 shadow-[0_18px_40px_-20px_rgb(11_59_36/0.45)] backdrop-blur">
                <p class="flex min-w-0 flex-1 items-center gap-2.5 text-[15px] text-ink-2"><Icon name="bell" :size="18" class="shrink-0 text-sea" />Saving sends the new targets to the patient's phone and re-checks today's meals.</p>
                <button class="btn-primary h-12 px-6 text-[16.5px]" :disabled="!canSave"><Icon name="check" :size="19" />{{ form.processing ? 'Saving…' : 'Save and Notify Patient' }}</button>
            </div>
        </form>

        <aside class="space-y-5">
            <section v-if="goal" class="card rise overflow-hidden">
                <div class="bg-[image:var(--gradient-brand)] px-6 py-5 text-white">
                    <p class="text-[15px] font-semibold text-white/75">Current Plan</p>
                    <p class="num mt-1 text-[34px] font-bold leading-none">{{ num(goal.calories) }} <span class="text-[16px] font-medium text-white/75">kcal / day</span></p>
                    <p class="mt-2 text-[14.5px] text-white/70">Since {{ date(goal.effective_from) }} · set by {{ goal.set_by_name ?? '—' }}</p>
                </div>
                <dl class="grid grid-cols-2 gap-px bg-line">
                    <div class="bg-surface px-5 py-3.5"><dt class="text-[14px] text-muted">Protein</dt><dd class="num text-[18px] font-bold">{{ goal.protein_g }} g</dd></div>
                    <div class="bg-surface px-5 py-3.5"><dt class="text-[14px] text-muted">Carbohydrates</dt><dd class="num text-[18px] font-bold">{{ goal.carbs_g }} g</dd></div>
                    <div class="bg-surface px-5 py-3.5"><dt class="text-[14px] text-muted">Fat</dt><dd class="num text-[18px] font-bold">{{ goal.fat_g }} g</dd></div>
                    <div class="bg-surface px-5 py-3.5"><dt class="text-[14px] text-muted">Water</dt><dd class="num text-[18px] font-bold">{{ (goal.water_ml / 1000).toFixed(1) }} L</dd></div>
                </dl>
                <p v-if="goal.notes" class="border-t border-line px-5 py-3.5 text-[15px] italic text-ink-2">“{{ goal.notes }}”</p>
            </section>

            <section class="card rise [animation-delay:.1s]">
                <div class="card-head"><div><h2 class="card-title">Goal History</h2><p class="card-sub">Every change is kept for your records</p></div></div>
                <ol class="stagger relative mx-6 mb-6 border-l-2 border-line-2 pl-6">
                    <li v-for="h in goalHistory" :key="h.id" class="relative pb-6 last:pb-0">
                        <span :class="['absolute -left-[33px] top-1 size-4 rounded-full ring-4 ring-surface', h.is_active ? 'bg-sea pulse-ring' : 'bg-line']" />
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-[16.5px] font-bold">{{ date(h.effective_from) }}</p>
                            <span v-if="h.is_active" class="chip-brand h-7 text-[13.5px]">In use</span>
                        </div>
                        <p class="num mt-1 text-[15.5px] font-semibold text-ink-2">{{ num(h.calories) }} kcal a day</p>
                        <p class="text-[14.5px] leading-relaxed text-muted">Protein {{ h.protein_g }} g · Carbs {{ h.carbs_g }} g · Fat {{ h.fat_g }} g · Water {{ (h.water_ml / 1000).toFixed(1) }} L</p>
                        <p class="text-[14.5px] leading-relaxed text-muted">{{ describeWeight(h.weekly_weight_change_kg) }} · {{ h.active_days_target }} exercise days · {{ h.weekly_compliance_target }}% green meals</p>
                        <p v-if="h.notes" class="mt-1.5 rounded-[10px] bg-canvas px-3 py-2 text-[14.5px] italic text-ink-2">“{{ h.notes }}”</p>
                        <p class="mt-1 text-[13.5px] text-faint">Set by {{ h.set_by }}</p>
                    </li>
                </ol>
            </section>
        </aside>
    </div>
</template>
