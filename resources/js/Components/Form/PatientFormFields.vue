<script setup>
import { computed, ref } from 'vue';
import Field from '@/Components/Field.vue';
import Icon from '@/Components/Icon.vue';
import FormSection from './FormSection.vue';
import UnitInput from './UnitInput.vue';
import ChoiceCards from './ChoiceCards.vue';

/* Shared by "Register Patient" and "Edit Patient". `form` is an Inertia useForm object. */
const props = defineProps({ form: Object, mode: { type: String, default: 'create' } });
const f = props.form;

const SEX = [
    { value: 'female', label: 'Female' },
    { value: 'male', label: 'Male' },
    { value: 'other', label: 'Other' },
];

const ACTIVITY = [
    { value: 'sedentary', label: 'Mostly sitting', description: 'Desk job, little or no exercise' },
    { value: 'light', label: 'Lightly active', description: 'Walks or light exercise 1–3 days a week' },
    { value: 'moderate', label: 'Moderately active', description: 'Exercise 3–5 days a week' },
    { value: 'active', label: 'Very active', description: 'Hard exercise 6–7 days a week' },
    { value: 'very_active', label: 'Extremely active', description: 'Physical job, or training twice a day' },
];

/* Live summary under the body measurements */
const bmi = computed(() => (f.height_cm > 0 && f.current_weight_kg > 0 ? f.current_weight_kg / (f.height_cm / 100) ** 2 : null));
const bmiBand = computed(() => {
    const b = bmi.value;
    if (b === null) return null;
    if (b < 18.5) return { label: 'Underweight', cls: 'bg-[#E8F1FB] text-[#2B6CB0]' };
    if (b < 25) return { label: 'Healthy weight', cls: 'bg-zg-50 text-zg' };
    if (b < 30) return { label: 'Overweight', cls: 'bg-zy-50 text-zy' };
    return { label: 'Obesity', cls: 'bg-zr-50 text-zr' };
});
const goalText = computed(() => {
    if (!(f.current_weight_kg > 0 && f.target_weight_kg > 0)) return null;
    const d = +(f.target_weight_kg - f.current_weight_kg).toFixed(1);
    if (Math.abs(d) < 0.5) return { text: 'Keep the current weight', weeks: null };
    const weeks = Math.ceil(Math.abs(d) / (d < 0 ? 0.5 : 0.25));
    return { text: `${d < 0 ? 'Lose' : 'Gain'} ${Math.abs(d)} kg`, weeks };
});

/* Allergies: stored as a comma-separated string, edited as removable tags */
const COMMON = ['Gluten', 'Lactose', 'Peanuts', 'Tree nuts', 'Hazelnuts', 'Shellfish', 'Fish', 'Eggs', 'Sesame', 'Soy'];
const tags = computed(() => (f.allergies ?? '').split(',').map((t) => t.trim()).filter(Boolean));
const setTags = (list) => (f.allergies = list.join(', '));
const hasTag = (t) => tags.value.some((x) => x.toLowerCase() === t.toLowerCase());
const toggleTag = (t) => setTags(hasTag(t) ? tags.value.filter((x) => x.toLowerCase() !== t.toLowerCase()) : [...tags.value, t]);
const draft = ref('');
const addDraft = () => {
    const t = draft.value.trim().replace(/,$/, '');
    if (t && !hasTag(t)) setTags([...tags.value, t]);
    draft.value = '';
};
const onTagKey = (e) => {
    if (e.key === 'Enter' || e.key === ',') { e.preventDefault(); addDraft(); }
    if (e.key === 'Backspace' && !draft.value && tags.value.length) setTags(tags.value.slice(0, -1));
};
</script>

<template>
    <div class="space-y-5">
        <FormSection step="1" title="Contact Details" :description="mode === 'create' ? 'The patient signs in to the mobile app with this e-mail address.' : 'Changing the e-mail changes the patient’s app login.'">
            <Field label="Full name" required :error="f.errors.name">
                <input v-model="f.name" class="input text-[17px]" autocomplete="off" placeholder="e.g. Ayşe Demir" />
            </Field>
            <div class="grid gap-4 sm:grid-cols-2">
                <Field label="E-mail address" required :error="f.errors.email" :hint="mode === 'create' ? 'Login details are sent here.' : null">
                    <input v-model="f.email" type="email" class="input" autocomplete="off" placeholder="name@gmail.com" />
                </Field>
                <Field label="Mobile phone" optional :error="f.errors.phone">
                    <input v-model="f.phone" type="tel" class="input num" placeholder="+90 5__ ___ __ __" />
                </Field>
            </div>
        </FormSection>

        <FormSection step="2" title="Body Measurements" description="Used to work out daily calorie needs and to track progress.">
            <Field label="Sex" required :error="f.errors.gender">
                <div class="grid grid-cols-3 gap-2">
                    <button v-for="s in SEX" :key="s.value" type="button"
                        :class="['pill h-12 justify-center rounded-[12px] px-3 text-center leading-tight', f.gender === s.value && 'pill-on']" @click="f.gender = s.value">{{ s.label }}</button>
                </div>
            </Field>
            <div class="grid gap-4 sm:grid-cols-2">
                <Field label="Age" required :error="f.errors.age"><UnitInput v-model="f.age" unit="years" min="12" max="110" placeholder="34" :invalid="!!f.errors.age" /></Field>
                <Field label="Height" required :error="f.errors.height_cm"><UnitInput v-model="f.height_cm" unit="cm" step="0.1" placeholder="165" :invalid="!!f.errors.height_cm" /></Field>
                <Field label="Current weight" required :error="f.errors.current_weight_kg"><UnitInput v-model="f.current_weight_kg" unit="kg" step="0.1" placeholder="78.5" :invalid="!!f.errors.current_weight_kg" /></Field>
                <Field label="Target weight" required :error="f.errors.target_weight_kg"><UnitInput v-model="f.target_weight_kg" unit="kg" step="0.1" placeholder="68" :invalid="!!f.errors.target_weight_kg" /></Field>
            </div>

            <Transition enter-from-class="opacity-0 translate-y-1" enter-active-class="transition duration-300">
                <div v-if="bmi" class="grid gap-3 rounded-[14px] bg-[image:var(--gradient-brand-soft)] p-4 ring-1 ring-brand-100 sm:grid-cols-2">
                    <div>
                        <p class="text-[14.5px] font-medium text-muted">Body mass index (BMI)</p>
                        <p class="mt-1 flex items-center gap-2.5"><span class="num text-[26px] font-bold leading-none">{{ bmi.toFixed(1) }}</span><span :class="['chip', bmiBand.cls]">{{ bmiBand.label }}</span></p>
                    </div>
                    <div v-if="goalText">
                        <p class="text-[14.5px] font-medium text-muted">Weight goal</p>
                        <p class="mt-1 text-[19px] font-bold leading-tight text-ink">{{ goalText.text }}</p>
                        <p v-if="goalText.weeks" class="text-[14.5px] text-muted">About {{ goalText.weeks }} weeks at a safe pace</p>
                    </div>
                </div>
            </Transition>
        </FormSection>

        <FormSection step="3" title="Daily Activity" description="Pick what best describes a normal week for the patient.">
            <ChoiceCards v-model="f.activity_level" :options="ACTIVITY" columns="sm:grid-cols-2" compact />
            <p v-if="f.errors.activity_level" class="error">{{ f.errors.activity_level }}</p>
        </FormSection>

        <FormSection step="4" title="Food Restrictions and Notes" description="Foods listed here make a meal turn red in the patient's app.">
            <Field label="Allergies or foods to avoid" optional :error="f.errors.allergies">
                <div class="flex min-h-12 flex-wrap items-center gap-2 rounded-[11px] border border-line bg-surface px-2.5 py-2 focus-within:border-sea focus-within:ring-4 focus-within:ring-sea/15">
                    <span v-for="t in tags" :key="t" class="pop inline-flex h-8 items-center gap-1.5 rounded-full bg-zr-50 pl-3 pr-1.5 text-[15px] font-semibold text-zr">
                        {{ t }}<button type="button" class="grid size-6 place-items-center rounded-full hover:bg-zr/10" :aria-label="`Remove ${t}`" @click="toggleTag(t)"><Icon name="x" :size="14" /></button>
                    </span>
                    <input v-model="draft" class="h-8 min-w-[180px] flex-1 bg-transparent px-1.5 text-[16px] outline-none placeholder:text-faint" :placeholder="tags.length ? 'Add another…' : 'Type a food and press Enter'" @keydown="onTagKey" @blur="addDraft" />
                </div>
                <div class="mt-2.5 flex flex-wrap items-center gap-2">
                    <span class="text-[14.5px] text-muted">Common:</span>
                    <button v-for="c in COMMON" :key="c" type="button"
                        :class="['inline-flex h-8 items-center gap-1 rounded-full border px-3 text-[14.5px] font-medium transition-colors', hasTag(c) ? 'border-zr/30 bg-zr-50 text-zr' : 'border-line bg-surface text-ink-2 hover:border-sea/40 hover:bg-brand-50']"
                        @click="toggleTag(c)"><Icon :name="hasTag(c) ? 'check' : 'plus'" :size="14" />{{ c }}</button>
                </div>
            </Field>
            <Field label="Medical notes" optional :error="f.errors.dietary_notes" hint="Conditions, medication or food preferences. The patient can also read these notes in the app.">
                <textarea v-model="f.dietary_notes" rows="3" class="input" placeholder="e.g. Type 2 diabetes, takes metformin. Prefers Mediterranean dishes." />
            </Field>
        </FormSection>
    </div>
</template>
