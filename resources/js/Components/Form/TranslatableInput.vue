<script setup>
/* A text in Turkish (required by TGK) and English (falls back to Turkish when left blank). */
import { useT } from '@/lib/i18n';

const model = defineModel({ type: Object, default: () => ({ tr: '', en: '' }) });
const props = defineProps({
    label: String,
    errors: { type: Object, default: () => ({}) },
    field: String,
    textarea: Boolean,
    rows: { type: Number, default: 3 },
    required: Boolean,
    hint: String,
    placeholder: { type: Object, default: () => ({}) },
    maxlength: Number,
});
const { t } = useT();
const error = (l) => props.errors[`${props.field}.${l}`];
const update = (l, v) => (model.value = { ...model.value, [l]: v });
</script>

<template>
    <div>
        <p v-if="label" class="label">
            {{ label }}<span v-if="required" class="ml-0.5 text-zr" aria-hidden="true">*</span>
        </p>
        <div class="grid gap-2.5 sm:grid-cols-2">
            <div v-for="l in ['tr', 'en']" :key="l">
                <div class="relative">
                    <span class="pointer-events-none absolute left-3 top-3 rounded-[6px] bg-canvas-2 px-1.5 py-0.5 text-[12.5px] font-bold uppercase text-ink-2">{{ l }}</span>
                    <textarea v-if="textarea" :value="model?.[l] ?? ''" :rows="rows" :maxlength="maxlength" :placeholder="placeholder[l]"
                        :aria-label="`${label} (${l === 'tr' ? t('common.turkish') : t('common.english')})`"
                        :class="['input h-auto py-2.5 pl-12 leading-relaxed', error(l) && 'input-invalid']" @input="update(l, $event.target.value)" />
                    <input v-else :value="model?.[l] ?? ''" :maxlength="maxlength" :placeholder="placeholder[l] ?? (l === 'en' ? t('common.optional') : '')"
                        :aria-label="`${label} (${l === 'tr' ? t('common.turkish') : t('common.english')})`"
                        :class="['input pl-12', error(l) && 'input-invalid']" @input="update(l, $event.target.value)" />
                </div>
                <p v-if="error(l)" class="error">{{ error(l) }}</p>
            </div>
        </div>
        <p v-if="hint" class="hint">{{ hint }}</p>
    </div>
</template>
