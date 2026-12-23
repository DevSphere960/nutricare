<script setup>
/* Number box with the unit written inside it, e.g. [ 78.5      kg ]. */
const model = defineModel({ type: [Number, String] });
defineProps({ unit: String, min: [Number, String], max: [Number, String], step: { type: [Number, String], default: 1 }, placeholder: String, invalid: Boolean, id: String });
</script>

<template>
    <div class="relative">
        <input :id="id" v-model.number="model" type="number" inputmode="decimal" :min="min" :max="max" :step="step" :placeholder="placeholder"
            :class="['input num pr-[4.5rem] text-[17px] font-semibold', invalid && 'input-invalid']" />
        <span class="pointer-events-none absolute right-4 top-1/2 -translate-y-1/2 text-[15.5px] font-medium text-muted">{{ unit }}</span>
    </div>
</template>
