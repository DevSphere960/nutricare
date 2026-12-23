<script setup>
import { Link } from '@inertiajs/vue3';
import Icon from './Icon.vue';

defineProps({ meta: Object, only: { type: Array, default: () => [] } });
</script>

<template>
    <div v-if="meta && meta.last_page > 1" class="flex items-center justify-between gap-3 border-t border-line px-4 py-3 text-[16px] text-muted">
        <span>Showing <span class="num text-ink">{{ meta.from }}–{{ meta.to }}</span> of <span class="num text-ink">{{ meta.total }}</span></span>
        <div class="flex items-center gap-1">
            <template v-for="(l, i) in meta.links" :key="i">
                <Link v-if="l.url" :href="l.url" :only="only.length ? only : undefined" preserve-scroll preserve-state
                    :class="['grid h-10 min-w-10 place-items-center rounded-[10px] px-2.5 font-semibold transition-colors', l.active ? 'bg-[image:var(--gradient-brand)] text-white' : 'text-ink-2 hover:bg-canvas-2']">
                    <Icon v-if="i === 0" name="chevron-left" :size="18" />
                    <Icon v-else-if="i === meta.links.length - 1" name="chevron-right" :size="18" />
                    <span v-else class="num">{{ l.label }}</span>
                </Link>
                <span v-else-if="l.label === '...'" class="px-1">…</span>
            </template>
        </div>
    </div>
</template>
