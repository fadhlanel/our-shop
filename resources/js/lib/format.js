const TIME_ZONE = 'Asia/Jakarta';
const numberFormatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });
const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

const partsFormatter = new Intl.DateTimeFormat('en-GB', {
    timeZone: TIME_ZONE,
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
    hourCycle: 'h23',
});

function toNumber(value) {
    const n = Number(value ?? 0);
    return Number.isFinite(n) ? n : 0;
}

const pad = (value) => String(value).padStart(2, '0');

function dateParts(value) {
    if (value === null || value === undefined || value === '') return null;

    if (typeof value === 'string') {
        const match = value.match(/^(\d{4})-(\d{2})-(\d{2})$/);
        if (match) {
            const year = Number(match[1]);
            const month = Number(match[2]);
            const day = Number(match[3]);
            const weekday = new Date(Date.UTC(year, month - 1, day)).getUTCDay();
            return { year, month, day, weekday, hour: 0, minute: 0 };
        }
    }

    const date = value instanceof Date ? value : new Date(value);
    if (Number.isNaN(date.getTime())) return null;

    const map = {};
    for (const part of partsFormatter.formatToParts(date)) {
        if (part.type !== 'literal') map[part.type] = part.value;
    }

    const year = Number(map.year);
    const month = Number(map.month);
    const day = Number(map.day);
    const hour = Number(map.hour) === 24 ? 0 : Number(map.hour);
    const weekday = new Date(Date.UTC(year, month - 1, day)).getUTCDay();

    return { year, month, day, weekday, hour, minute: Number(map.minute) };
}

export function formatNumber(value) {
    return numberFormatter.format(toNumber(value));
}

export function formatQty(value) {
    const n = toNumber(value);
    if (Number.isInteger(n)) return numberFormatter.format(n);
    return n.toLocaleString('id-ID', { maximumFractionDigits: 3 });
}

export function formatRupiah(value) {
    const n = toNumber(value);
    const sign = n < 0 ? '−' : '';
    return `${sign}Rp ${numberFormatter.format(Math.abs(n))}`;
}

export function formatCompactRupiah(value) {
    const n = toNumber(value);
    if (n <= 0) return '0';
    if (n >= 1_000_000_000) return `${(n / 1_000_000_000).toLocaleString('id-ID', { maximumFractionDigits: 1 })} M`;
    if (n >= 1_000_000) return `${(n / 1_000_000).toLocaleString('id-ID', { maximumFractionDigits: 1 })} jt`;
    if (n >= 1_000) return `${(n / 1_000).toLocaleString('id-ID', { maximumFractionDigits: 1 })} rb`;
    return numberFormatter.format(n);
}

export function formatDate(value) {
    const parts = dateParts(value);
    if (!parts) return '-';
    return `${parts.day} ${months[parts.month - 1]} ${parts.year}`;
}

export function formatDateShort(value) {
    const parts = dateParts(value);
    if (!parts) return '-';
    return `${parts.day} ${months[parts.month - 1]}`;
}

export function formatDateFull(value) {
    const parts = dateParts(value);
    if (!parts) return '-';
    return `${days[parts.weekday]}, ${parts.day} ${months[parts.month - 1]} ${parts.year}`;
}

export function formatDateTime(value) {
    const parts = dateParts(value);
    if (!parts) return '-';
    return `${parts.day} ${months[parts.month - 1]}, ${pad(parts.hour)}:${pad(parts.minute)}`;
}

export function formatDateTimeLong(value) {
    const parts = dateParts(value);
    if (!parts) return '-';
    return `${parts.day} ${months[parts.month - 1]} ${parts.year}, ${pad(parts.hour)}:${pad(parts.minute)} WIB`;
}

export function formatTimeWib(value) {
    const parts = dateParts(value);
    if (!parts) return '-';
    return `${pad(parts.hour)}:${pad(parts.minute)} WIB`;
}

export function todayInput() {
    const parts = dateParts(new Date());
    return `${parts.year}-${pad(parts.month)}-${pad(parts.day)}`;
}

export function initials(name) {
    const parts = String(name || '').trim().split(/\s+/).filter(Boolean);
    if (!parts.length) return '?';
    return (parts[0][0] + (parts.length > 1 ? parts[parts.length - 1][0] : '')).toUpperCase();
}
