<script setup>
/* Customer-facing layout of the QR menu: no sidebar, mobile first, TR/EN switch. */
import { Head, router } from '@inertiajs/vue3';
import Icon from '@/Components/Icon.vue';
import Toasts from '@/Components/Toasts.vue';
import { useT } from '@/lib/i18n';

defineProps({ title: String });
const { t, locale } = useT();

function setLocale(l) {
    const params = Object.fromEntries(new URLSearchParams(location.search));
    router.get(location.pathname, { ...params, lang: l }, { preserveScroll: true, replace: true });
}
</script>

<template>
    <Head :title="title" />
    <div class="min-h-screen bg-canvas" :lang="locale">
        <slot name="header" />
        <div class="fixed right-3 top-3 z-30">
            <div class="flex items-center gap-1 rounded-full border border-line bg-surface/90 p-1 shadow-[var(--shadow-pop)] backdrop-blur" role="group" :aria-label="t('pub.language')">
                <Icon name="globe" :size="16" class="ml-1.5 text-muted" />
                <button v-for="l in ['tr', 'en']" :key="l" :class="['h-8 rounded-full px-3 text-[14px] font-bold uppercase transition-colors', locale === l ? 'bg-[image:var(--gradient-brand)] text-white' : 'text-ink-2 hover:bg-canvas-2']" :aria-pressed="locale === l" @click="setLocale(l)">{{ l }}</button>
            </div>
        </div>
        <slot />
        <Toasts />
    </div>
</template>
