<script setup>
import Icon from './Icon.vue';
defineProps({ icon: { type: String, default: 'leaf' }, title: String, text: String });
</script>

<template>
    <div class="flex flex-col items-center justify-center px-6 py-12 text-center">
        <div class="grid size-11 place-items-center rounded-full border border-line bg-canvas text-muted"><Icon :name="icon" :size="20" /></div>
        <p class="mt-3 text-[16.5px] font-semibold">{{ title }}</p>
        <p v-if="text" class="mt-1 max-w-sm text-[16px] text-muted">{{ text }}</p>
        <div v-if="$slots.default" class="mt-4"><slot /></div>
    </div>
</template>
