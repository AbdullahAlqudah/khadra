export function formatMinor(value, currency, decimals) {
    try {
        if (
            typeof value === "number" &&
            !Number.isSafeInteger(value)
        ) {
            return "Amount exceeds display precision";
        }

        const raw = String(value);

        if (!/^-?\d+$/.test(raw)) {
            return `${value} minor units (${currency})`;
        }

        const amount = BigInt(raw);
        const digits = Number(decimals);

        if (
            !Number.isInteger(digits) ||
            digits < 0 ||
            digits > 6
        ) {
            return `${value} minor units (${currency})`;
        }

        const negative = amount < 0n;
        const absolute = negative ? -amount : amount;
        const divisor = 10n ** BigInt(digits);

        const whole = absolute / divisor;

        const fraction = (absolute % divisor)
            .toString()
            .padStart(digits, "0");

        const sign = negative ? "-" : "";

        return `${sign}${whole.toLocaleString("en-US")}${digits ? `.${fraction}` : ""} ${currency}`;
    } catch {
        return `${value} minor units (${currency})`;
    }
}