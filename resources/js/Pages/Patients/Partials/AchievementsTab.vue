<script setup>
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import Icon from '@/Components/Icon.vue';
import Medal from '@/Components/Medal.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { date } from '@/lib/format';

const props = defineProps({ patient: Object, achievements: Array, locked: Array });
const emit = defineEmits(['award']);
const revoke = ref(null);
const doRevoke = () => router.delete(route('patients.achievements.destroy', [props.patient.id, revoke.value.id]), { preserveScroll: true, onFinish: () => (revoke.value = null) });
</script>

<template>
    <div class="space-y-4">
        <section class="card">
            <div class="card-head">
                <div><h2 class="card-title">Earned</h2><p class="card-sub">{{ achievements.length }} badges · system milestones unlock automatically</p></div>
                <button class="btn-primary btn-sm" @click="emit('award')"><Icon name="plus" :size="17" />Award custom badge</button>
            </div>
            <div v-if="achievements.length" class="grid gap-3 px-5 pb-5 sm:grid-cols-2 xl:grid-cols-3">
                <div v-for="a in achievements" :key="a.id" class="group relative flex gap-3.5 rounded-[12px] border border-line p-4">
                    <Medal :icon="a.icon" :color="a.color" :size="48" />
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2">
                            <p class="truncate text-[16.5px] font-semibold">{{ a.name }}</p>
                            <span v-if="a.type === 'custom'" class="chip-brand h-5 text-[14px]">Custom</span>
                        </div>
                        <p class="mt-0.5 text-[15.5px] leading-snug text-muted">{{ a.description }}</p>
                        <p v-if="a.note" class="mt-1.5 text-[15.5px] italic text-ink-2">“{{ a.note }}”</p>
                        <p class="mt-1.5 text-[14.5px] text-faint">{{ date(a.awarded_at) }}</p>
                    </div>
                    <button v-if="a.type === 'custom'" class="absolute right-2 top-2 rounded p-1 text-faint opacity-0 transition hover:text-zr group-hover:opacity-100" title="Remove badge" @click="revoke = a"><Icon name="trash" :size="17" /></button>
                </div>
            </div>
            <EmptyState v-else icon="award" title="No Badges Yet" text="Milestones unlock as the patient logs meals, hits protein and water goals, and keeps streaks." />
        </section>

        <section v-if="locked.length" class="card">
            <div class="card-head"><div><h2 class="card-title">Still to Unlock</h2><p class="card-sub">System milestones</p></div></div>
            <div class="grid gap-3 px-5 pb-5 sm:grid-cols-2 xl:grid-cols-4">
                <div v-for="a in locked" :key="a.id" class="flex gap-3 rounded-[12px] border border-dashed border-line p-3.5">
                    <Medal :icon="a.icon" :color="a.color" :size="38" locked />
                    <div class="min-w-0"><p class="text-[16px] font-semibold text-ink-2">{{ a.name }}</p><p class="text-[15px] leading-snug text-muted">{{ a.description }}</p></div>
                </div>
            </div>
        </section>

        <ConfirmDialog :show="!!revoke" :title="`Remove “${revoke?.name}”?`" message="The badge is removed from the patient's profile." confirm-label="Remove" danger @close="revoke = null" @confirm="doRevoke" />
    </div>
</template>
