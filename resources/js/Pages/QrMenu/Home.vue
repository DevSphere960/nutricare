<script setup>
import { Link } from '@inertiajs/vue3';
import QrMenuLayout from '@/Layouts/QrMenuLayout.vue';
import Icon from '@/Components/Icon.vue';
import { useT } from '@/lib/i18n';

defineProps({ locale: String, patient: Object, meals: Array, restaurants: Array });
const { t } = useT();
const zoneStyle = { green: 'bg-zg-50 text-zg', yellow: 'bg-zy-50 text-zy', red: 'bg-zr-50 text-zr' };
const when = (iso, locale) => new Date(iso).toLocaleString(locale === 'tr' ? 'tr-TR' : 'en-GB', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });
</script>

<template>
    <QrMenuLayout :title="t('pub.home_title')">
        <main class="mx-auto max-w-[720px] px-4 py-16">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h1 class="text-[27px] font-bold tracking-[-0.02em]">{{ t('pub.home_title') }}</h1>
                    <p class="mt-1 text-[16px] text-muted">{{ t('pub.signed_in_as', { name: patient.name }) }} · {{ t('pub.home_text') }}</p>
                </div>
                <Link :href="route('qr-menu.logout')" method="post" as="button" class="btn-secondary btn-sm">{{ t('pub.sign_out') }}</Link>
            </div>

            <section v-if="restaurants.length" class="mt-8">
                <h2 class="mb-3 text-[18px] font-bold">{{ t('pub.recent_restaurants') }}</h2>
                <div class="grid gap-3 sm:grid-cols-2">
                    <Link v-for="r in restaurants" :key="r.token" :href="route('qr-menu.show', r.token)" class="card card-hover flex items-center gap-3 p-3">
                        <span class="grid size-12 place-items-center overflow-hidden rounded-[12px] bg-canvas-2 text-brand">
                            <img v-if="r.logo_url" :src="r.logo_url" alt="" class="size-full object-cover" /><Icon v-else name="utensils" :size="20" />
                        </span>
                        <span class="min-w-0 flex-1"><span class="block truncate font-semibold">{{ r.name }}</span><span class="block text-[14.5px] text-muted">{{ r.city }}</span></span>
                        <Icon name="chevron-right" :size="18" class="text-faint" />
                    </Link>
                </div>
            </section>

            <section class="mt-8">
                <h2 class="mb-3 text-[18px] font-bold">{{ t('pub.recent_meals') }}</h2>
                <p v-if="!meals.length" class="card p-8 text-center text-muted"><Icon name="qr" :size="28" class="mx-auto mb-2 text-faint" />{{ t('pub.no_meals') }}</p>
                <ul v-else class="card divide-y divide-line">
                    <li v-for="m in meals" :key="m.id" class="flex items-center gap-3 px-4 py-3">
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-semibold">{{ m.title }}</p>
                            <p class="text-[14.5px] text-muted">{{ m.restaurant }} · {{ t('pub.meal_' + m.meal_type) }} · {{ when(m.logged_at, locale) }}</p>
                        </div>
                        <span class="num text-[15px]">{{ m.calories }} kcal</span>
                        <span :class="['chip', zoneStyle[m.zone]]">{{ t('pub.zone_' + m.zone) }}</span>
                    </li>
                </ul>
            </section>
        </main>
    </QrMenuLayout>
</template>
