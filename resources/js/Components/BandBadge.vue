<script setup>
import { BANDS } from '@/lib/format';
defineProps({ band: String });
</script>

<template>
    <span v-if="band" :class="['chip', BANDS[band]?.cls]"><span :class="['dot', BANDS[band]?.dot]" />{{ BANDS[band]?.label }}</span>
</template>
