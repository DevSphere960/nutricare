<script setup>
import { computed } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AuthLayout from '@/Layouts/AuthLayout.vue';
import Icon from '@/Components/Icon.vue';

const props = defineProps({ forced: Boolean });
const form = useForm({ current_password: '', password: '', password_confirmation: '' });
const submit = () => form.put(route('password.change.update'), { onFinish: () => form.reset() });

const rules = computed(() => [
    { ok: form.password.length >= 10, label: 'At least 10 characters' },
    { ok: /[a-z]/.test(form.password) && /[A-Z]/.test(form.password), label: 'Upper- and lower-case letters' },
    { ok: /\d/.test(form.password), label: 'At least one number' },
    { ok: form.password && form.password === form.password_confirmation, label: 'Both entries match' },
]);
</script>

<template>
    <AuthLayout title="Set a New Password">
        <span class="grid size-10 place-items-center rounded-[11px] bg-brand-50 text-brand"><Icon name="key" :size="19" /></span>
        <h2 class="mt-5 text-[25px] font-semibold tracking-[-0.025em]">{{ forced ? 'Choose your own password' : 'Change password' }}</h2>
        <p class="mt-1.5 text-[16.5px] text-muted">
            {{ forced ? 'Your account was created with a temporary password. Replace it before continuing.' : 'You will stay signed in on this device; other sessions are signed out.' }}
        </p>

        <form class="mt-7 space-y-4" @submit.prevent="submit">
            <div>
                <label class="label" for="cur">{{ forced ? 'Temporary password' : 'Current password' }}</label>
                <input id="cur" v-model="form.current_password" type="password" autocomplete="current-password" :class="['input', form.errors.current_password && 'input-invalid']" />
                <p v-if="form.errors.current_password" class="error">{{ form.errors.current_password }}</p>
            </div>
            <div>
                <label class="label" for="new">New password</label>
                <input id="new" v-model="form.password" type="password" autocomplete="new-password" :class="['input', form.errors.password && 'input-invalid']" />
                <p v-if="form.errors.password" class="error">{{ form.errors.password }}</p>
            </div>
            <div>
                <label class="label" for="conf">Confirm new password</label>
                <input id="conf" v-model="form.password_confirmation" type="password" autocomplete="new-password" class="input" />
            </div>
            <ul class="grid grid-cols-2 gap-x-3 gap-y-1.5 rounded-[10px] border border-line bg-surface p-3 text-[15.5px]">
                <li v-for="r in rules" :key="r.label" :class="['flex items-center gap-1.5', r.ok ? 'text-brand' : 'text-muted']">
                    <Icon :name="r.ok ? 'check' : 'x'" :size="15" :stroke="2.4" />{{ r.label }}
                </li>
            </ul>
            <button class="btn-primary h-12 w-full" :disabled="form.processing || !rules.every((r) => r.ok)">Save password</button>
            <button v-if="forced" type="button" class="btn-ghost w-full" @click="router.post(route('logout'))">Sign out</button>
        </form>
    </AuthLayout>
</template>
