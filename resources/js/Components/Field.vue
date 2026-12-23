<script setup>
defineProps({ label: String, error: String, hint: String, for: String, optional: Boolean, required: Boolean });
</script>

<template>
    <div>
        <label v-if="label" :for="$props.for" class="label">
            {{ label }}<span v-if="required" class="ml-0.5 text-zr" aria-hidden="true">*</span>
            <span v-if="optional" class="ml-1.5 rounded-full bg-canvas-2 px-2 py-0.5 text-[13px] font-medium text-muted">optional</span>
        </label>
        <slot />
        <p v-if="error" class="error flex items-center gap-1.5"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="12" cy="12" r="10" /><path d="M12 8v5M12 16.5v.01" /></svg>{{ error }}</p>
        <p v-else-if="hint" class="hint">{{ hint }}</p>
    </div>
</template>
