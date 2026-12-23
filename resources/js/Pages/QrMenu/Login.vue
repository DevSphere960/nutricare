<script setup>
import { ref } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import QrMenuLayout from '@/Layouts/QrMenuLayout.vue';
import Icon from '@/Components/Icon.vue';
import { useT } from '@/lib/i18n';

const props = defineProps({ token: String, locale: String, restaurant: Object });
const { t } = useT();

const form = useForm({ email: '', password: '', remember: true, menu: props.token });
const show = ref(false);
const submit = () => form.post(route('qr-menu.login.store'), { onFinish: () => form.reset('password') });
</script>

<template>
    <QrMenuLayout :title="t('pub.login_title')">
        <main class="flex min-h-screen items-center justify-center px-4 py-16">
            <div class="rise w-full max-w-[420px]">
                <div class="mb-6 flex items-center gap-3">
                    <span class="grid size-14 place-items-center overflow-hidden rounded-[16px] bg-[image:var(--gradient-brand)] text-white">
                        <img v-if="restaurant?.logo_url" :src="restaurant.logo_url" alt="" class="size-full object-cover" />
                        <Icon v-else name="leaf" :size="26" :stroke="2" />
                    </span>
                    <div>
                        <p class="text-[19px] font-bold">{{ restaurant?.name ?? 'NutriCare' }}</p>
                        <p class="text-[15px] text-muted">NutriCare · QR</p>
                    </div>
                </div>

                <div class="card p-6">
                    <h1 class="text-[25px] font-semibold tracking-[-0.02em]">{{ t('pub.login_title') }}</h1>
                    <p class="mt-1 text-[15.5px] text-muted">{{ t('pub.login_text') }}</p>

                    <form class="mt-6 space-y-4" @submit.prevent="submit">
                        <div>
                            <label for="email" class="label">{{ t('pub.email') }}</label>
                            <input id="email" v-model="form.email" type="email" autocomplete="username" required autofocus :class="['input', form.errors.email && 'input-invalid']" />
                            <p v-if="form.errors.email" class="error">{{ form.errors.email }}</p>
                        </div>
                        <div>
                            <label for="password" class="label">{{ t('pub.password') }}</label>
                            <div class="relative">
                                <input id="password" v-model="form.password" :type="show ? 'text' : 'password'" autocomplete="current-password" required class="input pr-11" />
                                <button type="button" class="absolute right-2 top-1/2 -translate-y-1/2 rounded p-1 text-muted hover:text-ink" @click="show = !show"><Icon :name="show ? 'eye' : 'lock'" :size="19" /></button>
                            </div>
                        </div>
                        <label class="flex items-center gap-2 text-[15.5px] text-ink-2"><input v-model="form.remember" type="checkbox" class="size-4 accent-[#2E8B57]" />{{ t('pub.remember') }}</label>
                        <button class="btn-primary h-12 w-full text-[17px]" :disabled="form.processing"><Icon name="log-in" :size="18" />{{ t('pub.login') }}</button>
                    </form>
                </div>

                <div class="mt-5 flex flex-col items-center gap-2 text-[15px]">
                    <Link v-if="token" :href="route('qr-menu.show', token)" class="font-semibold text-brand hover:underline">← {{ t('pub.back_to_menu') }}</Link>
                    <a :href="route('login')" class="text-muted hover:text-ink">{{ t('pub.staff_login') }}</a>
                </div>
            </div>
        </main>
    </QrMenuLayout>
</template>
