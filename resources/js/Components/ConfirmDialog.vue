<script setup>
defineProps({
    show: Boolean,
    title: String,
    message: String,
    confirmLabel: { type: String, default: 'Confirm' },
    danger: Boolean,
    busy: Boolean,
});
const emit = defineEmits(['close', 'confirm']);
</script>

<template>
    <Teleport to="body">
        <Transition enter-active-class="transition duration-150" enter-from-class="opacity-0" leave-active-class="transition duration-100" leave-to-class="opacity-0">
            <div v-if="show" class="fixed inset-0 z-[60] grid place-items-center bg-ink/25 p-4 backdrop-blur-[2px]" @click.self="emit('close')">
                <div class="rise w-full max-w-[400px] rounded-[16px] border border-line bg-surface p-6 shadow-[var(--shadow-pop)]">
                    <h3 class="text-[18px] font-semibold">{{ title }}</h3>
                    <p class="mt-2 text-[16.5px] leading-relaxed text-muted">{{ message }}</p>
                    <div class="mt-6 flex justify-end gap-2">
                        <button class="btn-secondary" @click="emit('close')">Cancel</button>
                        <button :class="danger ? 'btn bg-zr text-white hover:bg-[#B91C1C]' : 'btn-primary'" :disabled="busy" @click="emit('confirm')">{{ confirmLabel }}</button>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
