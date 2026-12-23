<script setup>
defineProps({ rows: { type: Number, default: 3 }, variant: { type: String, default: 'list' } });
</script>

<template>
    <div v-if="variant === 'stat'" class="space-y-3">
        <div class="skeleton h-3 w-24" />
        <div class="skeleton h-8 w-20" />
        <div class="skeleton h-3 w-32" />
    </div>
    <div v-else-if="variant === 'chart'" class="flex h-[220px] items-end gap-2 px-1">
        <div v-for="i in 14" :key="i" class="skeleton flex-1" :style="{ height: 30 + ((i * 37) % 60) + '%' }" />
    </div>
    <div v-else class="divide-y divide-line-2">
        <div v-for="i in rows" :key="i" class="flex items-center gap-3 py-3">
            <div class="skeleton size-8 rounded-full" />
            <div class="flex-1 space-y-2">
                <div class="skeleton h-3" :style="{ width: 40 + ((i * 23) % 40) + '%' }" />
                <div class="skeleton h-2.5 w-1/4" />
            </div>
            <div class="skeleton h-6 w-14 rounded-full" />
        </div>
    </div>
</template>
