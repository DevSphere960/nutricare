<script setup>
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import AuthLayout from '@/Layouts/AuthLayout.vue';
import Icon from '@/Components/Icon.vue';

const form = useForm({ email: '', password: '', remember: false });
const show = ref(false);
const submit = () => form.post(route('login.store'), { onFinish: () => form.reset('password') });
</script>

<template>
    <AuthLayout title="Sign In">
        <div class="mb-8 flex items-center gap-2.5 lg:hidden">
            <span class="grid size-9 place-items-center rounded-[10px] bg-brand text-white"><Icon name="leaf" :size="19" :stroke="2" /></span>
            <span class="text-[19px] font-bold tracking-[-0.02em]">NutriCare</span>
        </div>
        <h2 class="text-[27px] font-semibold tracking-[-0.025em]">Sign In</h2>
        <p class="mt-1.5 text-[16.5px] text-muted">Administrators and nutritionists use the same sign-in. Patients sign in from the mobile app.</p>

        <form class="mt-8 space-y-4" @submit.prevent="submit">
            <div>
                <label for="email" class="label">Work email</label>
                <input id="email" v-model="form.email" type="email" autocomplete="username" autofocus required :class="['input', form.errors.email && 'input-invalid']" placeholder="you@clinic.com" />
                <p v-if="form.errors.email" class="error">{{ form.errors.email }}</p>
            </div>
            <div>
                <label for="password" class="label">Password</label>
                <div class="relative">
                    <input id="password" v-model="form.password" :type="show ? 'text' : 'password'" autocomplete="current-password" required class="input pr-10" />
                    <button type="button" class="absolute right-2 top-1/2 -translate-y-1/2 rounded p-1 text-muted hover:text-ink" :aria-label="show ? 'Hide password' : 'Show password'" @click="show = !show">
                        <Icon :name="show ? 'eye' : 'lock'" :size="19" />
                    </button>
                </div>
            </div>
            <label class="flex items-center gap-2 text-[16px] text-ink-2">
                <input v-model="form.remember" type="checkbox" class="size-4 rounded border-line accent-[#2E8B57]" /> Keep me signed in on this device
            </label>
            <button type="submit" class="btn-primary h-12 w-full text-[17px]" :disabled="form.processing">
                <span v-if="form.processing" class="size-4 animate-spin rounded-full border-2 border-white/30 border-t-white" />
                Sign in
            </button>
        </form>

        <p class="mt-8 rounded-[10px] border border-line bg-surface p-3.5 text-[16px] leading-relaxed text-muted">
            <Icon name="shield" :size="17" class="mr-1 inline -mt-0.5 text-brand" />
            There is no public sign-up. Nutritionist accounts are created by an administrator, and patient accounts by their nutritionist.
        </p>
    </AuthLayout>
</template>
