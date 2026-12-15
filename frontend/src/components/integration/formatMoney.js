export function formatMoney(value, decimals, currency) {
    if (value === null || value === undefined) return '—';

    if (!Number.isInteger(decimals) || decimals < 0 || decimals > 6) {
        return '—';
    }

    try {
        const amount = BigInt(value);
        const divisor = 10n ** BigInt(decimals);
        const negative = amount < 0n;
        const absolute = negative ? -amount : amount;

        const whole = absolute / divisor;
        const fraction = (absolute % divisor)
            .toString()
            .padStart(decimals, '0');

        return `${negative ? '-' : ''}${whole}${
            decimals ? '.' + fraction : ''
        } ${currency}`;
    } catch {
        return '—';
    }
}