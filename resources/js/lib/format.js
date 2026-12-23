const rtf = new Intl.RelativeTimeFormat('en', { numeric: 'auto' });

export function ago(iso) {
    if (!iso) return '—';
    const diff = (new Date(iso).getTime() - Date.now()) / 1000;
    const abs = Math.abs(diff);
    if (abs < 45) return 'just now';
    if (abs < 3600) return rtf.format(Math.round(diff / 60), 'minute');
    if (abs < 86400) return rtf.format(Math.round(diff / 3600), 'hour');
    if (abs < 86400 * 30) return rtf.format(Math.round(diff / 86400), 'day');
    return date(iso);
}

export const date = (iso, opts = { day: 'numeric', month: 'short', year: 'numeric' }) =>
    iso ? new Date(iso).toLocaleDateString('en-GB', opts) : '—';

export const time = (iso) => (iso ? new Date(iso).toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' }) : '');

export const dateTime = (iso) => (iso ? `${date(iso, { day: 'numeric', month: 'short' })}, ${time(iso)}` : '—');

export const weekday = (iso) => new Date(iso).toLocaleDateString('en-GB', { weekday: 'short' });

export const num = (v, d = 0) => (v === null || v === undefined || Number.isNaN(+v) ? '—' : (+v).toLocaleString('en-US', { maximumFractionDigits: d, minimumFractionDigits: d }));

export const signed = (v, d = 2) => (v === null || v === undefined ? '—' : `${v > 0 ? '+' : v < 0 ? '−' : '±'}${Math.abs(v).toFixed(d)}`);

export const bytes = (b) => (b < 1024 ? `${b} B` : b < 1048576 ? `${(b / 1024).toFixed(0)} KB` : `${(b / 1048576).toFixed(1)} MB`);

export const titleCase = (s) => (s || '').replace(/_/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase());

export const BANDS = {
    excellent: { label: 'Excellent', cls: 'bg-zg-50 text-zg', dot: 'bg-zg' },
    on_track: { label: 'On track', cls: 'bg-teal-50 text-teal', dot: 'bg-teal' },
    needs_attention: { label: 'Needs attention', cls: 'bg-zy-50 text-zy', dot: 'bg-zy' },
    at_risk: { label: 'At risk', cls: 'bg-zr-50 text-zr', dot: 'bg-zr' },
    no_goal: { label: 'No goals', cls: 'bg-canvas-2 text-muted', dot: 'bg-faint' },
};

export const ZONES = {
    green: { label: 'Green', cls: 'bg-zg-50 text-zg', dot: 'bg-zg', hex: '#16A34A' },
    yellow: { label: 'Yellow', cls: 'bg-zy-50 text-zy', dot: 'bg-zy', hex: '#D99A1E' },
    red: { label: 'Red', cls: 'bg-zr-50 text-zr', dot: 'bg-zr', hex: '#DC2626' },
};

export const MEALS = {
    breakfast: { label: 'Breakfast', short: 'B', tint: '#F4C66A' },
    lunch: { label: 'Lunch', short: 'L', tint: '#7CC49A' },
    dinner: { label: 'Dinner', short: 'D', tint: '#6C9BD2' },
    snack: { label: 'Snack', short: 'S', tint: '#C9A0DC' },
};

export const SEVERITY = {
    high: { label: 'High', cls: 'bg-zr-50 text-zr', bar: 'bg-zr' },
    medium: { label: 'Medium', cls: 'bg-zy-50 text-zy', bar: 'bg-zy' },
    low: { label: 'Low', cls: 'bg-canvas-2 text-ink-2', bar: 'bg-faint' },
};

export const BADGE_COLORS = {
    emerald: ['#E3F3E8', '#166534'],
    teal: ['#DFF3F0', '#2E8B57'],
    amber: ['#FBF0D9', '#B7791F'],
    rose: ['#FBE6E8', '#BE3455'],
    sky: ['#E2F0FA', '#2B78B5'],
    violet: ['#EEE8F8', '#6D4AB0'],
    cyan: ['#DFF4F7', '#0E8197'],
    slate: ['#ECEEF1', '#475569'],
};
