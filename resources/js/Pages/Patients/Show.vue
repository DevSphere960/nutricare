<script setup>
import { computed, ref } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Avatar from '@/Components/Avatar.vue';
import Icon from '@/Components/Icon.vue';
import Drawer from '@/Components/Drawer.vue';
import PatientFormFields from '@/Components/Form/PatientFormFields.vue';
import Field from '@/Components/Field.vue';
import Medal from '@/Components/Medal.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import OverviewTab from './Partials/OverviewTab.vue';
import GoalsTab from './Partials/GoalsTab.vue';
import MealsTab from './Partials/MealsTab.vue';
import AchievementsTab from './Partials/AchievementsTab.vue';
import { ago, BADGE_COLORS, num, titleCase } from '@/lib/format';

const props = defineProps({
    tab: String, filters: Object, patient: Object, goal: Object, goalHistory: Array, insights: Object,
    recentMeals: Array, meals: Object, mealTotals: Object, achievements: Array, lockedAchievements: Array, conversationId: Number,
});

const p = computed(() => props.patient);
const current = ref(props.tab);
const proposal = ref(null);
const setTab = (t) => {
    current.value = t;
    const url = new URL(location.href);
    url.searchParams.set('tab', t);
    history.replaceState(history.state, '', url);
};
const applyProposal = (prop) => { proposal.value = { ...prop }; setTab('goals'); window.scrollTo({ top: 0, behavior: 'smooth' }); };

const tabs = [
    { key: 'overview', label: 'Overview & Insights', icon: 'pulse' },
    { key: 'goals', label: 'Goals', icon: 'target' },
    { key: 'meals', label: 'Meal History', icon: 'utensils' },
    { key: 'achievements', label: 'Achievements', icon: 'award' },
];

/* Edit patient */
const editOpen = ref(false);
const edit = useForm({
    name: p.value.name, email: p.value.email, phone: p.value.phone ?? '', age: p.value.profile.age, gender: p.value.profile.gender, height_cm: p.value.profile.height_cm,
    current_weight_kg: p.value.profile.current_weight_kg, target_weight_kg: p.value.profile.target_weight_kg, activity_level: p.value.profile.activity_level,
    allergies: p.value.profile.allergies ?? '', dietary_notes: p.value.profile.dietary_notes ?? '',
});
const saveEdit = () => edit.put(route('patients.update', p.value.id), { preserveScroll: true, onSuccess: () => (editOpen.value = false) });

/* Award badge */
const badgeOpen = ref(false);
const badge = useForm({ name: '', description: '', icon: 'star', color: 'emerald', note: '' });
const icons = ['star', 'trophy', 'heart', 'leaf', 'flame', 'droplet', 'dumbbell', 'target', 'sparkles', 'award'];
const saveBadge = () => badge.post(route('patients.achievements.store', p.value.id), { preserveScroll: true, onSuccess: () => { badgeOpen.value = false; badge.reset(); setTab('achievements'); } });

/* Quick notification */
const notifyOpen = ref(false);
const notify = useForm({ audience: 'single', patient_id: p.value.id, title: '', body: '', action_route: 'general' });
const sendNotify = () => notify.post(route('notifications.store'), { preserveScroll: true, onSuccess: () => { notifyOpen.value = false; notify.reset('title', 'body'); } });

/* Account actions */
const confirm = ref(null);
const menu = ref(false);
const runConfirm = () => router[confirm.value.method](confirm.value.url, {}, { preserveScroll: true, onFinish: () => (confirm.value = null) });
</script>

<template>
    <AppLayout :title="p.name" :crumbs="[{ label: 'Patients', href: route('patients.index') }, { label: p.name }]">
        <template #actions>
            <Link :href="route('chat.index', conversationId)" class="btn-secondary"><Icon name="chat" :size="18" />Message</Link>
            <button class="btn-secondary" @click="notifyOpen = true"><Icon name="bell" :size="18" />Notify</button>
            <div class="relative">
                <button class="btn-icon btn-secondary" aria-label="More actions" @click="menu = !menu"><Icon name="more" /></button>
                <div v-if="menu" class="fixed inset-0 z-10" @click="menu = false" />
                <div v-if="menu" class="rise absolute right-0 z-20 mt-2 w-60 overflow-hidden rounded-[12px] border border-line bg-surface p-1 shadow-[var(--shadow-pop)]" @click="menu = false">
                    <button class="flex w-full items-center gap-2.5 rounded-[8px] px-3 py-2 text-left text-[16px] hover:bg-canvas" @click="editOpen = true"><Icon name="edit" :size="18" class="text-muted" />Edit patient details</button>
                    <button class="flex w-full items-center gap-2.5 rounded-[8px] px-3 py-2 text-left text-[16px] hover:bg-canvas" @click="confirm = { method: 'post', url: route('patients.credentials', p.id), title: 'Send New Login Details?', message: `A new temporary password is emailed to ${p.email}. Existing app sessions are signed out.`, label: 'Send' }"><Icon name="key" :size="18" class="text-muted" />Resend login details</button>
                    <button class="flex w-full items-center gap-2.5 rounded-[8px] px-3 py-2 text-left text-[16px] hover:bg-canvas" :class="p.status === 'active' ? 'text-zr' : ''" @click="confirm = { method: 'patch', url: route('patients.status', p.id), title: p.status === 'active' ? 'Suspend app access?' : 'Restore app access?', message: p.status === 'active' ? 'The patient is signed out of the app immediately and cannot sign in until you restore access.' : 'The patient can sign in to the app again.', label: p.status === 'active' ? 'Suspend' : 'Restore', danger: p.status === 'active' }">
                        <Icon :name="p.status === 'active' ? 'pause' : 'play'" :size="18" />{{ p.status === 'active' ? 'Suspend app access' : 'Restore app access' }}
                    </button>
                </div>
            </div>
        </template>

        <!-- Header -->
        <section class="mb-5 flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex items-center gap-4">
                <Avatar :name="p.name" :src="p.avatar_url" :size="60" />
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-[27px] font-semibold tracking-[-0.03em]">{{ p.name }}</h1>
                        <span v-if="p.status !== 'active'" class="chip bg-zy-50 text-zy">Suspended</span>
                        <span v-else-if="p.must_change_password" class="chip-neutral">Invited · not signed in yet</span>
                    </div>
                    <p class="mt-0.5 text-[16px] text-muted">{{ p.email }}<span v-if="p.phone"> · {{ p.phone }}</span> · last app sign-in {{ ago(p.last_login_at) }}</p>
                </div>
            </div>
            <dl class="grid grid-cols-3 gap-px overflow-hidden rounded-[12px] border border-line bg-line sm:grid-cols-6">
                <div class="bg-surface px-3.5 py-2.5"><dt class="text-[15px] font-medium text-muted">Age</dt><dd class="num whitespace-nowrap text-[18px] font-semibold">{{ p.profile.age }}</dd></div>
                <div class="bg-surface px-3.5 py-2.5"><dt class="text-[15px] font-medium text-muted">Sex</dt><dd class="text-[17px] font-semibold capitalize">{{ p.profile.gender }}</dd></div>
                <div class="bg-surface px-3.5 py-2.5"><dt class="text-[15px] font-medium text-muted">Height</dt><dd class="num whitespace-nowrap text-[18px] font-semibold">{{ num(p.profile.height_cm) }}<span class="text-[14.5px] text-muted"> cm</span></dd></div>
                <div class="bg-surface px-3.5 py-2.5"><dt class="text-[15px] font-medium text-muted">BMI</dt><dd class="num whitespace-nowrap text-[18px] font-semibold">{{ p.profile.bmi }}</dd></div>
                <div class="bg-surface px-3.5 py-2.5"><dt class="text-[15px] font-medium text-muted">Weight</dt><dd class="num whitespace-nowrap text-[18px] font-semibold">{{ num(p.profile.current_weight_kg, 1) }}<span class="text-[14.5px] text-muted"> kg</span></dd></div>
                <div class="bg-surface px-3.5 py-2.5"><dt class="text-[15px] font-medium text-muted">Target</dt><dd class="num whitespace-nowrap text-[18px] font-semibold">{{ num(p.profile.target_weight_kg, 1) }}<span class="text-[14.5px] text-muted"> kg</span></dd></div>
            </dl>
        </section>

        <div v-if="p.profile.allergies || p.profile.dietary_notes" class="mb-5 flex flex-wrap gap-x-6 gap-y-2 rounded-[12px] border border-line bg-surface px-4 py-3 text-[16px]">
            <p v-if="p.profile.allergies"><span class="font-semibold text-zr">Excluded:</span> <span class="text-ink-2">{{ p.profile.allergies }}</span></p>
            <p v-if="p.profile.dietary_notes"><span class="font-semibold text-ink">Notes:</span> <span class="text-ink-2">{{ p.profile.dietary_notes }}</span></p>
        </div>

        <!-- Tabs -->
        <nav class="mb-5 flex gap-1 overflow-x-auto border-b border-line">
            <button v-for="t in tabs" :key="t.key" :class="['-mb-px flex items-center gap-2 whitespace-nowrap border-b-2 px-3.5 pb-3 pt-1 text-[16px] font-semibold transition-colors', current === t.key ? 'border-brand text-ink' : 'border-transparent text-muted hover:text-ink']" @click="setTab(t.key)">
                <Icon :name="t.icon" :size="18" />{{ t.label }}
                <span v-if="t.key === 'achievements'" class="num rounded-full bg-canvas-2 px-1.5 text-[14.5px] text-muted">{{ achievements.length }}</span>
            </button>
        </nav>

        <OverviewTab v-show="current === 'overview'" :insights="insights" :goal="goal" :recent-meals="recentMeals" :patient="p" @apply="applyProposal" @tab="setTab" />
        <GoalsTab v-if="current === 'goals'" :patient="p" :goal="goal" :goal-history="goalHistory" :proposal="proposal" />
        <MealsTab v-if="current === 'meals'" :patient="p" :meals="meals" :totals="mealTotals" :filters="filters" />
        <AchievementsTab v-if="current === 'achievements'" :patient="p" :achievements="achievements" :locked="lockedAchievements" @award="badgeOpen = true" />

        <!-- Drawers -->
        <Drawer :show="editOpen" title="Edit Patient Details" :subtitle="`Changes to ${p.name}'s profile are saved immediately and shown in their app.`" width="max-w-[760px]" @close="editOpen = false">
            <form id="eform" @submit.prevent="saveEdit">
                <PatientFormFields :form="edit" mode="edit" />
            </form>
            <template #footer>
                <p v-if="Object.keys(edit.errors).length" class="mr-auto flex items-center gap-2 text-[15px] font-semibold text-zr"><Icon name="alert" :size="18" />Please check the highlighted fields</p>
                <button class="btn-secondary" @click="editOpen = false">Cancel</button>
                <button form="eform" class="btn-primary" :disabled="edit.processing || !edit.isDirty"><Icon name="check" :size="18" />{{ edit.processing ? 'Saving…' : 'Save Changes' }}</button>
            </template>
        </Drawer>

        <Drawer :show="badgeOpen" title="Award a Custom Badge" :subtitle="`Recognise ${p.name.split(' ')[0]}'s effort. They get a push notification.`" @close="badgeOpen = false">
            <form id="bform" class="space-y-5" @submit.prevent="saveBadge">
                <div class="flex items-center gap-4 rounded-[12px] border border-line bg-canvas p-4">
                    <Medal :icon="badge.icon" :color="badge.color" :size="56" />
                    <div class="min-w-0"><p class="truncate text-[17px] font-semibold">{{ badge.name || 'Badge name' }}</p><p class="text-[15.5px] text-muted">{{ badge.description || 'Short description' }}</p></div>
                </div>
                <Field label="Name" :error="badge.errors.name"><input v-model="badge.name" maxlength="80" class="input" placeholder="e.g. Weekend Warrior" /></Field>
                <Field label="Description" :error="badge.errors.description"><input v-model="badge.description" maxlength="200" class="input" placeholder="What did they achieve?" /></Field>
                <Field label="Icon">
                    <div class="flex flex-wrap gap-2">
                        <button v-for="i in icons" :key="i" type="button" :class="['grid size-10 place-items-center rounded-[10px] border transition-colors', badge.icon === i ? 'border-transparent bg-[image:var(--gradient-brand)] text-white shadow-[0_6px_14px_-8px_rgb(20_83_45/0.7)]' : 'border-line text-ink-2 hover:bg-canvas']" @click="badge.icon = i"><Icon :name="i" :size="20" /></button>
                    </div>
                </Field>
                <Field label="Colour">
                    <div class="flex gap-2">
                        <button v-for="(c, k) in BADGE_COLORS" :key="k" v-show="k !== 'cyan'" type="button" :class="['size-8 rounded-full border-2 transition', badge.color === k ? 'scale-110 border-ink' : 'border-transparent']" :style="{ background: c[1] }" :aria-label="k" @click="badge.color = k" />
                    </div>
                </Field>
                <Field label="Personal note" optional :error="badge.errors.note"><textarea v-model="badge.note" rows="2" maxlength="255" class="input" /></Field>
            </form>
            <template #footer>
                <button class="btn-secondary" @click="badgeOpen = false">Cancel</button>
                <button form="bform" class="btn-primary" :disabled="badge.processing"><Icon name="award" :size="18" />Award badge</button>
            </template>
        </Drawer>

        <Drawer :show="notifyOpen" title="Send Push Notification" :subtitle="`To ${p.name}'s phone`" @close="notifyOpen = false">
            <form id="nform" class="space-y-4" @submit.prevent="sendNotify">
                <Field label="Title" :error="notify.errors.title"><input v-model="notify.title" maxlength="120" class="input" placeholder="Quick check-in" /></Field>
                <Field label="Message" :error="notify.errors.body" :hint="`${notify.body.length}/500`"><textarea v-model="notify.body" maxlength="500" rows="4" class="input" /></Field>
                <Field label="Opens screen" :error="notify.errors.action_route">
                    <select v-model="notify.action_route" class="input"><option v-for="r in ['general', 'meal_log', 'goal_update', 'chat', 'progress', 'achievements']" :key="r" :value="r">{{ titleCase(r) }}</option></select>
                </Field>
            </form>
            <template #footer>
                <button class="btn-secondary" @click="notifyOpen = false">Cancel</button>
                <button form="nform" class="btn-primary" :disabled="notify.processing"><Icon name="send" :size="18" />Send</button>
            </template>
        </Drawer>

        <ConfirmDialog :show="!!confirm" :title="confirm?.title" :message="confirm?.message" :confirm-label="confirm?.label" :danger="confirm?.danger" @close="confirm = null" @confirm="runConfirm" />
    </AppLayout>
</template>
