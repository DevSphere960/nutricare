<script setup>
import Icon from '@/Components/Icon.vue';
/* A numbered block of a form: "1  Contact Details — who the patient is". */
defineProps({ step: [Number, String], icon: String, title: String, description: String, flat: Boolean });
</script>

<template>
    <section :class="flat ? '' : 'rounded-[16px] border border-line bg-surface p-5 sm:p-6'">
        <header class="mb-5 flex items-start gap-3.5">
            <span class="grid size-10 shrink-0 place-items-center rounded-full bg-[image:var(--gradient-brand)] text-[16px] font-bold text-white shadow-[0_6px_14px_-8px_rgb(20_83_45/0.7)]">
                <Icon v-if="icon" :name="icon" :size="19" /><template v-else>{{ step }}</template>
            </span>
            <div class="min-w-0 flex-1 pt-0.5">
                <h3 class="text-[19px] font-bold leading-tight tracking-[-0.01em] text-ink">{{ title }}</h3>
                <p v-if="description" class="mt-1 text-[15.5px] leading-snug text-muted">{{ description }}</p>
            </div>
            <slot name="aside" />
        </header>
        <div class="space-y-5"><slot /></div>
    </section>
</template>
