<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import Icon from './Icon.vue';

const page = usePage();
const items = ref([]);
let id = 0;

function push(type, text) {
    if (!text) return;
    const t = { id: ++id, type, text };
    items.value.push(t);
    setTimeout(() => (items.value = items.value.filter((i) => i.id !== t.id)), 4800);
}

watch(() => page.props.flash, (f) => {
    push('success', f?.success);
    push('error', f?.error);
}, { immediate: true, deep: true });

const onToast = (e) => push(e.detail.type ?? 'success', e.detail.text);
onMounted(() => window.addEventListener('toast', onToast));
onBeforeUnmount(() => window.removeEventListener('toast', onToast));
</script>

<template>
    <div class="pointer-events-none fixed bottom-5 right-5 z-[70] flex w-[360px] max-w-[calc(100vw-2.5rem)] flex-col gap-2">
        <TransitionGroup enter-active-class="transition duration-300 ease-[var(--ease-out-soft)]" enter-from-class="translate-y-2 opacity-0" leave-active-class="transition duration-200" leave-to-class="opacity-0">
            <div v-for="t in items" :key="t.id" class="pointer-events-auto flex items-start gap-3 rounded-[12px] border border-line bg-ink px-4 py-3 text-[16px] text-white shadow-[var(--shadow-pop)]">
                <span :class="['mt-0.5 grid size-5 place-items-center rounded-full', t.type === 'error' ? 'bg-zr' : 'bg-brand']">
                    <Icon :name="t.type === 'error' ? 'x' : 'check'" :size="14" :stroke="2.5" />
                </span>
                <p class="flex-1 leading-snug">{{ t.text }}</p>
                <button class="text-white/50 hover:text-white" @click="items = items.filter((i) => i.id !== t.id)"><Icon name="x" :size="17" /></button>
            </div>
        </TransitionGroup>
    </div>
</template>
