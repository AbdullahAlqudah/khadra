export function normalizeMonth(value) {
    if (typeof value !== 'number' && typeof value !== 'string') {
        return null;
    }

    if (typeof value === 'string' && !/^\d{1,2}$/.test(value.trim())) {
        return null;
    }

    const month = Number(value);

    return Number.isInteger(month) && month >= 1 && month <= 12
        ? month
        : null;
}

export function monthWindow(start, end) {
    const first = normalizeMonth(start);
    const last = normalizeMonth(end);

    if (first === null || last === null) {
        return [];
    }

    const result = [first];

    while (result[result.length - 1] !== last) {
        result.push((result[result.length - 1] % 12) + 1);
    }

    return result;
}

export function monthName(month, locale = 'en') {
    const normalized = normalizeMonth(month);

    if (normalized === null) {
        return null;
    }

    return new Intl.DateTimeFormat(locale, {
        month: 'short',
        timeZone: 'UTC',
    }).format(new Date(Date.UTC(2026, normalized - 1, 1)));
}

export function safeReferenceUrl(value) {
    if (typeof value !== 'string' || !value.trim()) {
        return null;
    }

    try {
        const url = new URL(value);

        if (
            !['http:', 'https:'].includes(url.protocol) ||
            url.username ||
            url.password
        ) {
            return null;
        }

        return url.href;
    } catch {
        return null;
    }
}

export function normalizePlantSlug(value) {
    return typeof value === 'string' &&
        value.length <= 150 &&
        /^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(value)
        ? value
        : null;
}

export function normalizePage(value) {
    const number = Number(value);

    return Number.isSafeInteger(number) && number >= 1
        ? number
        : 1;
}