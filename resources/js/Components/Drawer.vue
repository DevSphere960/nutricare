<script setup>
import { onBeforeUnmount, watch } from 'vue';
import Icon from './Icon.vue';

const props = defineProps({
    show: Boolean,
    title: String,
    subtitle: String,
    width: { type: String, default: 'max-w-[560px]' },
});
const emit = defineEmits(['close']);

const onKey = (e) => e.key === 'Escape' && props.show && emit('close');
watch(() => props.show, (v) => {
    document.body.style.overflow = v ? 'hidden' : '';
    v ? window.addEventListener('keydown', onKey) : window.removeEventListener('keydown', onKey);
});
onBeforeUnmount(() => {
    document.body.style.overflow = '';
    window.removeEventListener('keydown', onKey);
});
</script>

<template>
    <Teleport to="body">
        <Transition enter-active-class="transition duration-200" enter-from-class="opacity-0" leave-active-class="transition duration-150" leave-to-class="opacity-0">
            <div v-if="show" class="fixed inset-0 z-40 bg-forest/25 backdrop-blur-[3px]" @click="emit('close')" />
        </Transition>
        <Transition enter-active-class="transition duration-300 ease-[var(--ease-out-soft)]" enter-from-class="translate-x-full" leave-active-class="transition duration-200 ease-in" leave-to-class="translate-x-full">
            <aside v-if="show" role="dialog" aria-modal="true" :class="['fixed inset-y-0 right-0 z-50 flex w-full flex-col bg-surface shadow-[var(--shadow-drawer)] border-l border-line', width]">
                <header class="flex items-start justify-between gap-4 border-b border-line px-7 py-6">
                    <div>
                        <h2 class="text-[22px] font-bold tracking-[-0.015em]">{{ title }}</h2>
                        <p v-if="subtitle" class="mt-0.5 text-[16px] text-muted">{{ subtitle }}</p>
                    </div>
                    <button class="btn-icon btn-ghost -mr-2 -mt-1" aria-label="Close" @click="emit('close')"><Icon name="x" /></button>
                </header>
                <div class="flex-1 overflow-y-auto px-7 py-6 scrollbar-thin"><slot /></div>
                <footer v-if="$slots.footer" class="flex items-center justify-end gap-2 border-t border-line bg-canvas/60 px-7 py-4"><slot name="footer" /></footer>
            </aside>
        </Transition>
    </Teleport>
</template>
