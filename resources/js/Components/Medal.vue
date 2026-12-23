<script setup>
import { computed } from 'vue';
import Icon from './Icon.vue';
import { BADGE_COLORS } from '@/lib/format';

const props = defineProps({
    icon: { type: String, default: 'award' },
    color: { type: String, default: 'emerald' },
    size: { type: Number, default: 44 },
    locked: Boolean,
});
const map = { utensils: 'utensils', flame: 'flame', dumbbell: 'dumbbell', droplet: 'droplet', leaf: 'leaf', target: 'target', 'trending-down': 'trending-down', trophy: 'trophy', star: 'star', heart: 'heart', sparkles: 'sparkles', award: 'award' };
const c = computed(() => (props.locked ? ['#F1EFEA', '#A3A9B3'] : BADGE_COLORS[props.color] ?? BADGE_COLORS.emerald));
</script>

<template>
    <span class="relative inline-grid shrink-0 place-items-center rounded-full" :style="{ width: size + 'px', height: size + 'px', background: c[0], color: c[1], boxShadow: locked ? 'none' : `inset 0 0 0 1.5px ${c[1]}22` }">
        <Icon :name="map[icon] ?? 'award'" :size="Math.round(size * 0.45)" :stroke="1.9" />
        <span v-if="locked" class="absolute -bottom-0.5 -right-0.5 grid size-4 place-items-center rounded-full border border-line bg-surface text-faint"><Icon name="lock" :size="9" :stroke="2.4" /></span>
    </span>
</template>
