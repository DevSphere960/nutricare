<script setup>
import Icon from '@/Components/Icon.vue';
/* Radio choices shown as large cards with a short explanation under each title. */
const model = defineModel();
defineProps({ options: Array, columns: { type: String, default: 'sm:grid-cols-2' }, compact: Boolean });
</script>

<template>
    <div :class="['grid gap-2.5', columns]" role="radiogroup">
        <button v-for="o in options" :key="o.value" type="button" role="radio" :aria-checked="model === o.value"
            :class="['group relative flex items-start gap-3 rounded-[14px] border-2 text-left transition-all duration-200',
                compact ? 'px-4 py-3' : 'px-4 py-3.5',
                model === o.value ? 'border-sea bg-brand-50 shadow-[0_8px_20px_-14px_rgb(20_83_45/0.8)]' : 'border-line bg-surface hover:border-sea/40 hover:bg-canvas']"
            @click="model = o.value">
            <span :class="['mt-0.5 grid size-6 shrink-0 place-items-center rounded-full border-2 transition-colors', model === o.value ? 'border-sea bg-sea text-white' : 'border-[#CBD5D0] bg-white']">
                <Icon v-if="model === o.value" name="check" :size="14" :stroke="3" />
            </span>
            <span class="min-w-0">
                <span class="flex items-center gap-2 text-[16.5px] font-semibold text-ink"><Icon v-if="o.icon" :name="o.icon" :size="19" class="text-sea" />{{ o.label }}</span>
                <span v-if="o.description" class="mt-0.5 block text-[15px] leading-snug text-muted">{{ o.description }}</span>
            </span>
        </button>
    </div>
</template>
