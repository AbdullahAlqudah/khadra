export function formatWalletMoney(
    amountMinor,
    decimalPlaces,
    currency
) {
    const value = String(amountMinor);

    if (
        !/^\d{1,30}$/.test(value) ||
        !Number.isInteger(decimalPlaces) ||
        decimalPlaces < 0 ||
        decimalPlaces > 6 ||
        !/^[A-Z]{3}$/.test(currency)
    ) {
        return "—";
    }

    const amount = BigInt(value);
    const divisor = 10n ** BigInt(decimalPlaces);

    const whole = amount / divisor;

    if (decimalPlaces === 0) {
        return `${whole} ${currency}`;
    }

    const fraction = String(amount % divisor)
        .padStart(decimalPlaces, "0");

    return `${whole}.${fraction} ${currency}`;
}