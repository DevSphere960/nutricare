<script setup>
import { ZONES } from '@/lib/format';
defineProps({ zone: String, compact: Boolean });
</script>

<template>
    <span v-if="zone" :class="['chip', ZONES[zone].cls]">
        <span :class="['dot', ZONES[zone].dot]" />
        <span v-if="!compact">{{ ZONES[zone].label }}</span>
    </span>
</template>
