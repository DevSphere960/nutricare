<script setup>
import { computed, ref } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Avatar from '@/Components/Avatar.vue';
import Field from '@/Components/Field.vue';
import Icon from '@/Components/Icon.vue';
import FormSection from '@/Components/Form/FormSection.vue';
import { ago } from '@/lib/format';

const props = defineProps({ profile: Object });
const isNutritionist = props.profile.role === 'nutritionist';

const DAY = { mon: 'Monday', tue: 'Tuesday', wed: 'Wednesday', thu: 'Thursday', fri: 'Friday', sat: 'Saturday', sun: 'Sunday' };
const WEEKDAYS = ['mon', 'tue', 'wed', 'thu', 'fri'];
const FOCUS_SUGGESTIONS = ['Weight management', 'Type 2 diabetes', 'Insulin resistance', 'PCOS', 'Heart health', 'Sports nutrition', 'Pregnancy', 'Mediterranean diet', 'Eating out', 'Post-bariatric'];

const form = useForm({
    name: props.profile.name,
    phone: props.profile.phone ?? '',
    title: props.profile.title ?? '',
    specialization: props.profile.specialization ?? '',
    bio: props.profile.bio ?? '',
    clinic_name: props.profile.clinic_name ?? '',
    clinic_address: props.profile.clinic_address ?? '',
    specializations: [...props.profile.specializations],
    qualifications: props.profile.qualifications.map((q) => ({ ...q })),
    consultation_hours: props.profile.consultation_hours.map((h) => ({ ...h })),
});

const save = () => form.put(route('profile.update'), { preserveScroll: true, onSuccess: () => form.defaults() });
const discard = () => { form.reset(); form.clearErrors(); };

/* ---------------------------------------------------------------- photo */
const fileInput = ref(null);
const uploading = ref(false);
const upload = (e) => {
    const f = e.target.files[0];
    if (!f) return;
    uploading.value = true;
    router.post(route('profile.avatar'), { avatar: f }, { forceFormData: true, preserveScroll: true, onFinish: () => { uploading.value = false; e.target.value = ''; } });
};
const removePhoto = () => router.delete(route('profile.avatar.remove'), { preserveScroll: true });

/* --------------------------------------------------------- focus areas */
const tag = ref('');
const hasFocus = (t) => form.specializations.some((s) => s.toLowerCase() === t.toLowerCase());
const addFocus = (t = tag.value) => {
    t = t.trim().replace(/,$/, '');
    if (t && !hasFocus(t) && form.specializations.length < 12) form.specializations.push(t);
    tag.value = '';
};
const removeFocus = (i) => form.specializations.splice(i, 1);
const onFocusKey = (e) => {
    if (e.key === 'Enter' || e.key === ',') { e.preventDefault(); addFocus(); }
    if (e.key === 'Backspace' && !tag.value && form.specializations.length) form.specializations.pop();
};
const suggestions = computed(() => FOCUS_SUGGESTIONS.filter((s) => !hasFocus(s)).slice(0, 6));

/* ------------------------------------------------------ qualifications */
const addQualification = () => form.qualifications.push({ degree: '', institution: '', year: new Date().getFullYear() });
const qualError = (i, key) => form.errors[`qualifications.${i}.${key}`];

/* ------------------------------------------------- consultation hours */
const SLOTS = Array.from({ length: 35 }, (_, i) => {
    const m = 6 * 60 + i * 30; // 06:00 → 23:00
    return `${String(Math.floor(m / 60)).padStart(2, '0')}:${String(m % 60).padStart(2, '0')}`;
});
const slotsFor = (v) => (v && !SLOTS.includes(v) ? [...SLOTS, v].sort() : SLOTS);
const minutes = (t) => { const [h, m] = (t ?? '00:00').split(':').map(Number); return h * 60 + m; };
const duration = (h) => {
    const d = minutes(h.to) - minutes(h.from);
    if (d <= 0) return null;
    const hrs = Math.floor(d / 60), mins = d % 60;
    return mins ? `${hrs} h ${mins} min` : `${hrs} hours`;
};
const toggleDay = (h) => {
    h.enabled = !h.enabled;
    if (h.enabled && !h.from) { h.from = '09:00'; h.to = '17:00'; }
};
const copyMonday = () => {
    const mon = form.consultation_hours.find((h) => h.day === 'mon');
    form.consultation_hours.filter((h) => WEEKDAYS.includes(h.day) && h.day !== 'mon').forEach((h) => Object.assign(h, { enabled: mon.enabled, from: mon.from, to: mon.to }));
};
const openDays = computed(() => form.consultation_hours.filter((h) => h.enabled).length);
const hoursInvalid = computed(() => form.consultation_hours.some((h) => h.enabled && minutes(h.to) <= minutes(h.from)));

/* --------------------------------------------- live preview + progress */
const todayKey = ['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat'][new Date().getDay()];
const today = computed(() => form.consultation_hours.find((h) => h.day === todayKey));
const checklist = computed(() => [
    { label: 'Profile photo', done: !!props.profile.avatar_url },
    { label: 'Professional title', done: !!form.title.trim() },
    { label: 'A short bio', done: form.bio.trim().length >= 80 },
    { label: 'Focus areas', done: form.specializations.length > 0 },
    { label: 'Qualifications', done: form.qualifications.some((q) => q.degree && q.institution) },
    { label: 'Consultation hours', done: openDays.value > 0 },
]);
const completeness = computed(() => Math.round((checklist.value.filter((c) => c.done).length / checklist.value.length) * 100));
const bioPct = computed(() => Math.min(100, (form.bio.length / 3000) * 100));
</script>

<template>
    <AppLayout title="My Profile" :crumbs="[{ label: 'Account' }, { label: 'My Profile' }]">
        <div class="mx-auto max-w-[1200px] pb-28">
            <!-- ============================================================ Hero -->
            <section class="rise relative overflow-hidden rounded-[20px] border border-line bg-surface shadow-[var(--shadow-card)]">
                <div class="relative h-[120px] overflow-hidden bg-[image:var(--gradient-brand)]">
                    <div class="drift pointer-events-none absolute -top-40 right-[12%] size-[380px] rounded-full bg-[radial-gradient(circle,rgb(134_239_172/0.3),transparent_65%)]" />
                    <div class="pointer-events-none absolute -bottom-24 left-[30%] size-[260px] rounded-full bg-[radial-gradient(circle,rgb(255_255_255/0.12),transparent_65%)]" />
                    <p class="absolute right-6 top-5 hidden items-center gap-2 rounded-full bg-white/12 px-3.5 py-1.5 text-[14px] font-semibold text-white ring-1 ring-white/20 sm:inline-flex">
                        <Icon :name="isNutritionist ? 'stethoscope' : 'shield'" :size="16" />{{ isNutritionist ? 'Nutritionist account' : 'Administrator account' }}
                    </p>
                </div>

                <div class="flex flex-wrap items-end gap-x-6 gap-y-4 px-6 pb-6 sm:px-8">
                    <div class="group relative -mt-14">
                        <div class="rounded-full bg-surface p-1.5 shadow-[0_12px_28px_-14px_rgb(11_59_36/0.55)]">
                            <Avatar :name="profile.name" :src="profile.avatar_url" :size="112" />
                        </div>
                        <input ref="fileInput" type="file" accept="image/png,image/jpeg,image/webp" class="hidden" @change="upload" />
                        <button type="button" :disabled="uploading" :aria-label="profile.avatar_url ? 'Change photo' : 'Upload photo'"
                            class="absolute bottom-2 right-1 grid size-10 place-items-center rounded-full bg-[image:var(--gradient-brand)] text-white shadow-lg ring-4 ring-surface transition-transform hover:scale-110 active:scale-95"
                            @click="fileInput.click()">
                            <Icon :name="uploading ? 'refresh' : 'camera'" :size="18" :class="uploading && 'animate-spin'" />
                        </button>
                    </div>

                    <div class="min-w-0 flex-1 pb-1">
                        <h1 class="truncate text-[28px] font-bold leading-tight tracking-[-0.02em] text-ink">{{ form.name || profile.name }}</h1>
                        <p v-if="isNutritionist" class="mt-0.5 text-[17px] text-ink-2">
                            {{ form.title || 'Add your professional title' }}<span v-if="form.specialization" class="text-muted"> · {{ form.specialization }}</span>
                        </p>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <span class="chip bg-canvas text-ink-2 ring-1 ring-line"><Icon name="mail" :size="15" />{{ profile.email }}</span>
                            <span v-if="form.phone" class="chip bg-canvas text-ink-2 ring-1 ring-line"><Icon name="phone" :size="15" /><span class="num">{{ form.phone }}</span></span>
                            <span v-if="profile.license_number" class="chip bg-brand-50 text-brand ring-1 ring-brand-100"><Icon name="shield" :size="15" />Licence <span class="num">{{ profile.license_number }}</span></span>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 pb-1">
                        <button type="button" class="btn-secondary" :disabled="uploading" @click="fileInput.click()"><Icon name="camera" :size="18" />{{ profile.avatar_url ? 'Change Photo' : 'Upload Photo' }}</button>
                        <button v-if="profile.avatar_url" type="button" class="btn-ghost" @click="removePhoto">Remove</button>
                    </div>
                </div>
            </section>

            <form class="mt-6 grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_350px]" @submit.prevent="save">
                <!-- ======================================================= Form -->
                <div class="stagger min-w-0 space-y-5">
                    <FormSection step="1" title="Personal Details" :description="isNutritionist ? 'Your name and title appear next to every message you send.' : 'Your administrator account details.'">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <Field label="Full name" required :error="form.errors.name"><input v-model="form.name" class="input" autocomplete="name" /></Field>
                            <Field label="Mobile phone" optional :error="form.errors.phone"><input v-model="form.phone" type="tel" class="input num" placeholder="+90 5__ ___ __ __" /></Field>
                            <template v-if="isNutritionist">
                                <Field label="Professional title" optional :error="form.errors.title" hint="For example: Registered Dietitian, MSc">
                                    <input v-model="form.title" class="input" placeholder="Registered Dietitian, MSc" />
                                </Field>
                                <Field label="Main specialty" required :error="form.errors.specialization" hint="One short line shown under your name.">
                                    <input v-model="form.specialization" class="input" placeholder="Clinical nutrition & weight management" />
                                </Field>
                            </template>
                        </div>
                    </FormSection>

                    <template v-if="isNutritionist">
                        <FormSection step="2" title="About You" description="Patients read this on the “My Nutritionist” screen of their app. Write in plain, friendly words.">
                            <Field label="Short bio" optional :error="form.errors.bio">
                                <textarea v-model="form.bio" rows="6" maxlength="3000" class="input leading-relaxed" placeholder="Tell patients about your experience and how you like to work with them." />
                                <div class="mt-2 flex items-center gap-3">
                                    <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-line-2"><div class="h-full rounded-full bg-[image:var(--gradient-brand)] transition-[width] duration-300" :style="{ width: bioPct + '%' }" /></div>
                                    <span class="num text-[14px] text-muted">{{ form.bio.length }} / 3000</span>
                                </div>
                            </Field>

                            <Field label="Areas you focus on" optional :error="form.errors.specializations" hint="Up to 12. Press Enter after each one.">
                                <div class="flex min-h-12 flex-wrap items-center gap-2 rounded-[11px] border border-line bg-surface px-2.5 py-2 focus-within:border-sea focus-within:ring-4 focus-within:ring-sea/15">
                                    <span v-for="(s, i) in form.specializations" :key="s" class="pop inline-flex h-8 items-center gap-1.5 rounded-full bg-brand-50 pl-3 pr-1.5 text-[15px] font-semibold text-brand ring-1 ring-brand-100">
                                        {{ s }}<button type="button" class="grid size-6 place-items-center rounded-full hover:bg-brand/10" :aria-label="`Remove ${s}`" @click="removeFocus(i)"><Icon name="x" :size="14" /></button>
                                    </span>
                                    <input v-model="tag" class="h-8 min-w-[180px] flex-1 bg-transparent px-1.5 text-[16px] outline-none placeholder:text-faint" :placeholder="form.specializations.length ? 'Add another…' : 'Type an area and press Enter'" @keydown="onFocusKey" @blur="addFocus()" />
                                </div>
                                <div v-if="suggestions.length" class="mt-2.5 flex flex-wrap items-center gap-2">
                                    <span class="text-[14.5px] text-muted">Suggestions:</span>
                                    <button v-for="s in suggestions" :key="s" type="button" class="inline-flex h-8 items-center gap-1 rounded-full border border-line bg-surface px-3 text-[14.5px] font-medium text-ink-2 transition-colors hover:border-sea/40 hover:bg-brand-50" @click="addFocus(s)">
                                        <Icon name="plus" :size="14" />{{ s }}
                                    </button>
                                </div>
                            </Field>
                        </FormSection>

                        <FormSection step="3" title="Qualifications" description="Degrees and certificates. Patients see these under your bio.">
                            <template #aside>
                                <button v-if="form.qualifications.length" type="button" class="btn-secondary btn-sm" :disabled="form.qualifications.length >= 12" @click="addQualification"><Icon name="plus" :size="17" />Add</button>
                            </template>

                            <TransitionGroup tag="div" class="space-y-3" enter-from-class="opacity-0 -translate-y-1" enter-active-class="transition duration-300" leave-to-class="opacity-0" leave-active-class="transition duration-200">
                                <div v-for="(q, i) in form.qualifications" :key="i" class="rounded-[14px] border border-line bg-canvas/60 p-4">
                                    <div class="mb-3 flex items-center gap-3">
                                        <span class="grid size-9 place-items-center rounded-[10px] bg-brand-50 text-brand ring-1 ring-brand-100"><Icon name="award" :size="18" /></span>
                                        <p class="flex-1 text-[16px] font-semibold text-ink">{{ q.degree || 'New qualification' }}</p>
                                        <button type="button" class="btn-ghost btn-sm text-muted hover:bg-zr-50 hover:text-zr" :aria-label="`Remove ${q.degree || 'qualification'}`" @click="form.qualifications.splice(i, 1)"><Icon name="trash" :size="17" />Remove</button>
                                    </div>
                                    <div class="grid gap-3 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_110px]">
                                        <Field label="Degree or certificate" :error="qualError(i, 'degree')"><input v-model="q.degree" class="input" placeholder="MSc Clinical Nutrition" /></Field>
                                        <Field label="University" :error="qualError(i, 'institution')"><input v-model="q.institution" class="input" placeholder="Hacettepe University" /></Field>
                                        <Field label="Year" :error="qualError(i, 'year')"><input v-model.number="q.year" type="number" min="1950" max="2100" class="input num" /></Field>
                                    </div>
                                </div>
                            </TransitionGroup>

                            <button v-if="!form.qualifications.length" type="button" class="flex w-full flex-col items-center gap-2 rounded-[14px] border-2 border-dashed border-line px-6 py-8 text-center transition-colors hover:border-sea/50 hover:bg-brand-50/50" @click="addQualification">
                                <span class="grid size-12 place-items-center rounded-full bg-brand-50 text-brand"><Icon name="award" :size="22" /></span>
                                <span class="text-[17px] font-semibold text-ink">Add Your First Qualification</span>
                                <span class="text-[15px] text-muted">For example, your nutrition degree and the year you finished it.</span>
                            </button>
                        </FormSection>

                        <FormSection step="4" title="Clinic and Consultation Hours" description="Patients see where you work and when you usually reply to messages.">
                            <div class="grid gap-4 sm:grid-cols-2">
                                <Field label="Clinic name" optional :error="form.errors.clinic_name"><input v-model="form.clinic_name" class="input" placeholder="Moda Nutrition Clinic" /></Field>
                                <Field label="Clinic address" optional :error="form.errors.clinic_address"><input v-model="form.clinic_address" class="input" placeholder="Street, district, city" /></Field>
                            </div>

                            <div>
                                <div class="mb-2.5 flex flex-wrap items-center justify-between gap-2">
                                    <p class="label mb-0">Weekly hours <span class="ml-1 font-normal text-muted">· open {{ openDays }} {{ openDays === 1 ? 'day' : 'days' }} a week</span></p>
                                    <button type="button" class="btn-ghost btn-sm text-brand" @click="copyMonday"><Icon name="refresh" :size="16" />Copy Monday to All Weekdays</button>
                                </div>
                                <ul class="overflow-hidden rounded-[14px] border border-line">
                                    <li v-for="h in form.consultation_hours" :key="h.day"
                                        :class="['flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3 transition-colors [&:not(:last-child)]:border-b [&:not(:last-child)]:border-line-2', h.enabled ? 'bg-surface' : 'bg-canvas/70']">
                                        <button type="button" role="switch" :aria-checked="h.enabled" :aria-label="`${DAY[h.day]} open`"
                                            :class="['relative h-7 w-12 shrink-0 rounded-full transition-colors duration-200', h.enabled ? 'bg-[image:var(--gradient-brand)]' : 'bg-line']" @click="toggleDay(h)">
                                            <span :class="['absolute top-1 size-5 rounded-full bg-white shadow transition-[left] duration-200', h.enabled ? 'left-6' : 'left-1']" />
                                        </button>
                                        <span :class="['w-28 text-[16.5px] font-semibold', h.enabled ? 'text-ink' : 'text-muted']">{{ DAY[h.day] }}</span>
                                        <template v-if="h.enabled">
                                            <select v-model="h.from" class="input num h-11 w-[112px]" :aria-label="`${DAY[h.day]} from`">
                                                <option v-for="s in slotsFor(h.from)" :key="s" :value="s">{{ s }}</option>
                                            </select>
                                            <span class="text-[15px] text-muted">to</span>
                                            <select v-model="h.to" :class="['input num h-11 w-[112px]', minutes(h.to) <= minutes(h.from) && 'border-zr ring-4 ring-zr/10']" :aria-label="`${DAY[h.day]} to`">
                                                <option v-for="s in slotsFor(h.to)" :key="s" :value="s">{{ s }}</option>
                                            </select>
                                            <span v-if="duration(h)" class="chip ml-auto bg-brand-50 text-brand"><Icon name="clock" :size="15" />{{ duration(h) }}</span>
                                            <span v-else class="ml-auto text-[14.5px] font-semibold text-zr">End time must be after start</span>
                                        </template>
                                        <span v-else class="text-[16px] text-faint">Closed</span>
                                    </li>
                                </ul>
                            </div>
                        </FormSection>
                    </template>
                </div>

                <!-- ===================================================== Side -->
                <aside class="space-y-5">
                    <!-- Live preview -->
                    <div v-if="isNutritionist" class="rise overflow-hidden rounded-[18px] border border-line bg-surface shadow-[var(--shadow-card)]">
                        <div class="flex items-center justify-between border-b border-line px-5 py-3.5">
                            <h2 class="text-[17px] font-bold text-ink">How Patients See You</h2>
                            <span class="inline-flex items-center gap-1.5 text-[13.5px] font-semibold text-sea"><span class="pulse-ring size-2 rounded-full bg-sea" />Live preview</span>
                        </div>
                        <div class="p-4">
                            <div class="overflow-hidden rounded-[16px] ring-1 ring-line">
                                <div class="relative bg-[image:var(--gradient-brand)] px-5 pb-5 pt-6 text-center text-white">
                                    <div class="mx-auto w-fit rounded-full p-1 ring-2 ring-white/40"><Avatar :name="form.name" :src="profile.avatar_url" :size="72" /></div>
                                    <p class="mt-3 text-[18px] font-bold leading-tight">{{ form.name || 'Your name' }}</p>
                                    <p class="mt-0.5 text-[14.5px] text-white/80">{{ form.title || 'Professional title' }}</p>
                                </div>
                                <div class="space-y-3.5 bg-surface p-4">
                                    <p :class="['flex items-center gap-2 rounded-[10px] px-3 py-2 text-[14.5px] font-semibold', today?.enabled ? 'bg-brand-50 text-brand' : 'bg-canvas text-muted']">
                                        <Icon name="clock" :size="16" />
                                        <template v-if="today?.enabled">Available today <span class="num ml-auto">{{ today.from }}–{{ today.to }}</span></template>
                                        <template v-else>Not available today</template>
                                    </p>
                                    <p v-if="form.specialization" class="text-[15px] font-semibold text-ink">{{ form.specialization }}</p>
                                    <div v-if="form.specializations.length" class="flex flex-wrap gap-1.5">
                                        <span v-for="s in form.specializations.slice(0, 4)" :key="s" class="rounded-full bg-canvas px-2.5 py-1 text-[13px] font-medium text-ink-2 ring-1 ring-line">{{ s }}</span>
                                        <span v-if="form.specializations.length > 4" class="rounded-full px-2 py-1 text-[13px] font-medium text-muted">+{{ form.specializations.length - 4 }} more</span>
                                    </div>
                                    <p class="line-clamp-4 text-[14.5px] leading-relaxed text-ink-2">{{ form.bio || 'Your bio will appear here.' }}</p>
                                    <ul v-if="form.qualifications.some((q) => q.degree)" class="space-y-1.5 border-t border-line-2 pt-3">
                                        <li v-for="(q, i) in form.qualifications.filter((q) => q.degree).slice(0, 3)" :key="i" class="flex items-start gap-2 text-[14px]">
                                            <Icon name="award" :size="16" class="mt-0.5 shrink-0 text-sea" />
                                            <span><span class="font-semibold text-ink">{{ q.degree }}</span><span class="text-muted"> · {{ q.institution }}<template v-if="q.year">, {{ q.year }}</template></span></span>
                                        </li>
                                    </ul>
                                    <p v-if="form.clinic_name" class="flex items-start gap-2 border-t border-line-2 pt-3 text-[14px] text-ink-2">
                                        <Icon name="home" :size="16" class="mt-0.5 shrink-0 text-sea" /><span><span class="font-semibold text-ink">{{ form.clinic_name }}</span><br v-if="form.clinic_address" />{{ form.clinic_address }}</span>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Completeness -->
                    <div v-if="isNutritionist" class="rise rounded-[18px] border border-line bg-surface p-5 shadow-[var(--shadow-card)]">
                        <div class="flex items-baseline justify-between">
                            <h2 class="text-[17px] font-bold text-ink">Profile Strength</h2>
                            <span class="num text-[22px] font-bold text-brand">{{ completeness }}%</span>
                        </div>
                        <div class="mt-2.5 h-2 overflow-hidden rounded-full bg-line-2"><div class="h-full rounded-full bg-[image:var(--gradient-brand)] transition-[width] duration-500" :style="{ width: completeness + '%' }" /></div>
                        <ul class="mt-4 space-y-2">
                            <li v-for="c in checklist" :key="c.label" class="flex items-center gap-2.5 text-[15px]">
                                <span :class="['grid size-5 shrink-0 place-items-center rounded-full transition-colors', c.done ? 'bg-sea text-white' : 'ring-2 ring-inset ring-line']"><Icon v-if="c.done" name="check" :size="12" :stroke="3" /></span>
                                <span :class="c.done ? 'text-ink-2' : 'text-muted'">{{ c.label }}</span>
                            </li>
                        </ul>
                    </div>

                    <!-- Security -->
                    <div class="rise rounded-[18px] border border-line bg-surface p-5 shadow-[var(--shadow-card)]">
                        <h2 class="text-[17px] font-bold text-ink">Sign-In and Security</h2>
                        <dl class="mt-3 space-y-3 text-[15px]">
                            <div>
                                <dt class="text-muted">Sign-in e-mail</dt>
                                <dd class="mt-0.5 break-all font-semibold text-ink">{{ profile.email }}</dd>
                                <dd class="text-[13.5px] text-faint">Ask an administrator to change it.</dd>
                            </div>
                            <div>
                                <dt class="text-muted">Password</dt>
                                <dd class="mt-0.5 font-semibold text-ink">{{ profile.password_changed_at ? `Changed ${ago(profile.password_changed_at)}` : 'Never changed' }}</dd>
                            </div>
                        </dl>
                        <Link :href="route('password.change')" class="btn-secondary mt-4 w-full"><Icon name="key" :size="18" />Change Password</Link>
                    </div>
                </aside>

                <!-- ================================================ Save bar -->
                <Teleport to="body">
                <Transition enter-from-class="translate-y-6 opacity-0" enter-active-class="transition duration-300 ease-out" leave-to-class="translate-y-6 opacity-0" leave-active-class="transition duration-200">
                    <div v-if="form.isDirty || form.hasErrors" class="fixed inset-x-0 bottom-5 z-30 flex justify-center px-4 lg:pl-[280px]">
                        <div class="flex w-full max-w-[760px] flex-wrap items-center gap-3 rounded-[16px] bg-forest px-5 py-3.5 text-white shadow-[0_18px_40px_-14px_rgb(11_59_36/0.7)] ring-1 ring-white/10">
                            <span class="grid size-9 place-items-center rounded-full bg-white/12"><Icon :name="form.hasErrors ? 'alert' : 'edit'" :size="18" /></span>
                            <p class="min-w-0 flex-1 text-[16px] font-semibold">
                                {{ form.hasErrors ? 'Some details need fixing' : 'You have unsaved changes' }}
                                <span v-if="hoursInvalid" class="block text-[14px] font-normal text-white/75">One day closes before it opens.</span>
                            </p>
                            <button type="button" class="btn h-11 bg-white/10 px-4 text-white ring-1 ring-white/20 hover:bg-white/20" @click="discard">Discard</button>
                            <button class="btn h-11 bg-white px-5 text-forest shadow hover:bg-[#ECFDF3]" :disabled="form.processing || hoursInvalid">
                                <Icon :name="form.processing ? 'refresh' : 'check'" :size="18" :class="form.processing && 'animate-spin'" />{{ form.processing ? 'Saving…' : 'Save Changes' }}
                            </button>
                        </div>
                    </div>
                </Transition>
                </Teleport>
            </form>
        </div>
    </AppLayout>
</template>
