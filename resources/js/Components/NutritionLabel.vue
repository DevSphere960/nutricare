<script setup>
/*
 * EU 1169/2011 / TGK style nutrition declaration: per 100 g and per serving, with
 * %RI per serving for energy and macros and %NRV for vitamins and minerals.
 */
import { computed } from 'vue';
import { formatAmount, labelRows } from '@/lib/nutrition';
import { translate } from '@/lib/i18n';

const props = defineProps({
    nutrition: { type: Object, required: true },
    catalogue: { type: Array, required: true },
    locale: { type: String, default: 'tr' },
    significantShare: { type: Number, default: 0.15 },
    compact: Boolean,
});

const t = (k, p) => translate(props.locale, k, p);
const rows = computed(() => labelRows(props.nutrition, props.catalogue, { significantShare: props.significantShare }));
const serving = computed(() => Math.round(Number(props.nutrition.serving_g) || 0));
const per100kj = computed(() => (serving.value ? (props.nutrition.energy_kj * 100) / props.nutrition.serving_g : null));
const amount = (row, v) => formatAmount(row.code, v, row.unit, props.locale);
</script>

<template>
    <div :class="['overflow-hidden rounded-[12px] border-2 border-ink bg-surface text-ink', compact ? 'text-[14.5px]' : 'text-[15.5px]']">
        <div class="border-b-2 border-ink px-3.5 py-2 font-bold">{{ t('pub.nutrition_title') }}</div>
        <table class="w-full border-collapse">
            <thead>
                <tr class="border-b border-ink/70 text-left text-[13.5px] font-semibold text-ink-2">
                    <th class="px-3 py-1.5" />
                    <th class="px-2 py-1.5 text-right">{{ t('pub.per_100') }}</th>
                    <th class="px-2 py-1.5 text-right">{{ t('pub.per_portion', { g: serving }) }}</th>
                    <th class="px-3.5 py-1.5 text-right">{{ t('pub.ri') }}</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="row in rows" :key="row.code" :class="['border-b border-line last:border-0', row.group === 'vitamin' && row === rows.find((r) => r.group === 'vitamin') && 'border-t-2 border-t-ink/60']">
                    <template v-if="row.code === 'ENERC_KCAL'">
                        <th class="px-3.5 py-1.5 text-left font-semibold">{{ row.name }}</th>
                        <td class="num whitespace-nowrap px-2 py-1.5 text-right">{{ formatAmount('', per100kj, 'kJ', locale) }} kJ<br />{{ amount(row, row.per100) }} kcal</td>
                        <td class="num whitespace-nowrap px-2 py-1.5 text-right">{{ formatAmount('', nutrition.energy_kj, 'kJ', locale) }} kJ<br />{{ amount(row, row.value) }} kcal</td>
                        <td class="num px-3.5 py-1.5 text-right font-semibold">{{ row.ri !== null ? row.ri + '%' : '' }}</td>
                    </template>
                    <template v-else>
                        <th :class="['py-1.5 text-left', row.sub ? 'pl-7 pr-3.5 font-normal text-ink-2' : 'px-3.5 font-semibold']">{{ row.name }}</th>
                        <td class="num whitespace-nowrap px-2 py-1.5 text-right">{{ amount(row, row.per100) }} {{ row.unit }}</td>
                        <td class="num whitespace-nowrap px-2 py-1.5 text-right">{{ amount(row, row.value) }} {{ row.unit }}</td>
                        <td class="num px-3.5 py-1.5 text-right">{{ row.ri !== null ? row.ri + '%' : '' }}</td>
                    </template>
                </tr>
            </tbody>
        </table>
        <p class="border-t border-ink/70 px-3.5 py-2 text-[13px] leading-snug text-muted">{{ t('pub.ri_note') }}</p>
    </div>
</template>
