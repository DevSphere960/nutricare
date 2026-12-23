<script setup>
import { MEALS } from '@/lib/format';
defineProps({ meal: Object, size: { type: Number, default: 44 } });
</script>

<template>
    <div class="relative shrink-0 overflow-hidden rounded-[10px] border border-line" :style="{ width: size + 'px', height: size + 'px' }">
        <img v-if="meal.photo_url" :src="meal.photo_url" :alt="meal.title" class="size-full object-cover" loading="lazy" />
        <div v-else class="grid size-full place-items-center" :style="{ background: `linear-gradient(140deg, ${MEALS[meal.meal_type].tint}33, ${MEALS[meal.meal_type].tint}66)` }">
            <svg :width="size * 0.5" :height="size * 0.5" viewBox="0 0 24 24" fill="none" stroke="#0F172A" stroke-opacity=".45" stroke-width="1.6" stroke-linecap="round">
                <circle cx="12" cy="12" r="8.5" /><circle cx="12" cy="12" r="4.5" />
            </svg>
        </div>
    </div>
</template>
