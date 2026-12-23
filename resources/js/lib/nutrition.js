/*
 * Nutrition label helpers for the QR menu and the restaurant dashboard.
 * Rounding follows the EU guidance on tolerances and rounding for nutrition labelling
 * (European Commission, 2012), which the Turkish Food Codex also applies.
 */

/** Catalogue code => key in an item's `nutrition` object (mandatory nutrients stored on the dish). */
export const COLUMN_KEYS = {
    ENERC_KCAL: 'energy_kcal',
    FAT: 'fat_g',
    FASAT: 'saturates_g',
    CHOAVL: 'carbs_g',
    SUGAR: 'sugars_g',
    FIBTG: 'fiber_g',
    PROCNT: 'protein_g',
    NACL: 'salt_g',
};

/** "of which" rows are indented under their parent nutrient. */
export const SUB_ROWS = ['FASAT', 'FAMS', 'FAPU', 'SUGAR', 'POLYL', 'STARCH'];

const FATTY = ['FASAT', 'FAMS', 'FAPU'];

/** Raw amount of a nutrient (per serving) from an item's `nutrition` object. */
export function amountOf(nutrition, code) {
    const key = COLUMN_KEYS[code];
    const v = key ? nutrition[key] : nutrition.extra?.[code];
    return v === null || v === undefined || v === '' ? null : Number(v);
}

const fmt = (v, digits, locale) => Number(v).toLocaleString(locale === 'tr' ? 'tr-TR' : 'en-GB', { maximumFractionDigits: digits, minimumFractionDigits: digits });

/** A value rounded and written the way it appears on an EU/TGK label. */
export function formatAmount(code, value, unit, locale = 'tr') {
    if (value === null || value === undefined || Number.isNaN(value)) return '—';
    const v = Math.max(0, value);
    if (unit === 'kcal' || unit === 'kJ') return fmt(Math.round(v), 0, locale);

    if (code === 'NACL') {
        if (v >= 1) return fmt(v, 1, locale);
        if (v > 0.0125) return fmt(v, 2, locale);
        return '0';
    }
    if (unit === 'g') {
        const floor = FATTY.includes(code) ? 0.1 : 0.5;
        if (v >= 10) return fmt(Math.round(v), 0, locale);
        if (v > floor) return fmt(v, 1, locale);
        return '0';
    }
    // Vitamins and minerals: three significant figures.
    if (v === 0) return '0';
    const digits = Math.max(0, 2 - Math.floor(Math.log10(v)));
    return fmt(Number(v.toPrecision(3)), Math.min(digits, 3), locale);
}

/** Percentage of the reference intake / NRV, rounded to a whole number. */
export const riPercent = (value, nrv) => (value === null || !nrv ? null : Math.round((value / nrv) * 100));

/**
 * Label rows for one serving: mandatory nutrients always, optional ones when declared.
 * Vitamins and minerals are listed only when they reach the "significant amount"
 * (default 15 % of the NRV per 100 g or per serving).
 */
export function labelRows(nutrition, catalogue, { significantShare = 0.15 } = {}) {
    const serving = Number(nutrition.serving_g) || 0;
    const per100 = (v) => (v === null || !serving ? null : (v * 100) / serving);

    return catalogue
        .map((n) => {
            const value = amountOf(nutrition, n.code);
            return { ...n, value, per100: per100(value), sub: SUB_ROWS.includes(n.code), ri: riPercent(value, n.nrv) };
        })
        .filter((row) => {
            if (row.mandatory) return true;
            if (row.value === null) return false;
            if (row.group === 'vitamin' || row.group === 'mineral') {
                return row.nrv && (row.value >= row.nrv * significantShare || (row.per100 ?? 0) >= row.nrv * significantShare);
            }
            return true;
        });
}

/** Sums the nutrition of several dishes ([{nutrition, quantity}]) into one plate. */
export function sumPlate(lines) {
    const total = { serving_g: 0, energy_kcal: 0, energy_kj: 0, fat_g: 0, saturates_g: 0, carbs_g: 0, sugars_g: 0, fiber_g: null, protein_g: 0, salt_g: 0, sodium_mg: 0, extra: {} };
    for (const { nutrition: n, quantity: q } of lines) {
        for (const k of ['serving_g', 'energy_kcal', 'energy_kj', 'fat_g', 'saturates_g', 'carbs_g', 'sugars_g', 'protein_g', 'salt_g', 'sodium_mg']) {
            total[k] += (Number(n[k]) || 0) * q;
        }
        if (n.fiber_g !== null && n.fiber_g !== undefined) total.fiber_g = (total.fiber_g ?? 0) + n.fiber_g * q;
        for (const [code, v] of Object.entries(n.extra ?? {})) total.extra[code] = (total.extra[code] ?? 0) + v * q;
    }
    return total;
}

/** Relative gap between declared kcal and 4P + 4C + 9F + 2Fibre (EU Annex XIV); null when nothing to compare. */
export function energyDeviation(n, factors = { protein_g: 4, carbs_g: 4, fat_g: 9, fiber_g: 2 }) {
    const estimate = Object.entries(factors).reduce((s, [k, f]) => s + (Number(n[k]) || 0) * f, 0);
    if (!estimate) return null;
    return { estimate: Math.round(estimate), deviation: Math.abs((Number(n.energy_kcal) || 0) - estimate) / estimate };
}

/** Price in the restaurant's currency. */
export const money = (v, currency = 'TRY', locale = 'tr') =>
    v === null || v === undefined ? '' : Number(v).toLocaleString(locale === 'tr' ? 'tr-TR' : 'en-GB', { style: 'currency', currency, maximumFractionDigits: Number.isInteger(+v) ? 0 : 2 });
