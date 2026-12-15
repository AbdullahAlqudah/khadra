export function safeInteger(value) {
    if (typeof value !== "number" && typeof value !== "string") {
        return null;
    }

    if (typeof value === "string" && !/^\d+$/.test(value)) {
        return null;
    }

    const number = Number(value);

    return Number.isSafeInteger(number) && number >= 0
        ? number
        : null;
}

export function validQuantity(value) {
    const quantity = safeInteger(value);

    return quantity !== null &&
        quantity >= 1 &&
        quantity <= 999;
}

export function lineSubtotal(unitPrice, quantity) {
    const price = safeInteger(unitPrice);
    const count = safeInteger(quantity);

    if (
        price === null ||
        price === 0 ||
        !validQuantity(count)
    ) {
        return null;
    }

    const subtotal = price * count;

    return Number.isSafeInteger(subtotal)
        ? subtotal
        : null;
}

export function summarizeCart(lines) {
    const invalid = reason => ({
        valid: false,
        reason,
        lineCount: Array.isArray(lines) ? lines.length : 0,
        itemCount: null,
        subtotalMinor: null,
        currency: null,
        decimalPlaces: null,
    });

    if (!Array.isArray(lines)) {
        return invalid("invalid_cart");
    }

    if (lines.length === 0) {
        return {
            valid: true,
            reason: null,
            lineCount: 0,
            itemCount: 0,
            subtotalMinor: 0,
            currency: null,
            decimalPlaces: null,
        };
    }

    let subtotalMinor = 0;
    let itemCount = 0;
    let currency = null;
    let decimalPlaces = null;

    const seen = new Set();

    for (const line of lines) {
        if (!line || typeof line !== "object") {
            return invalid("invalid_line");
        }

        const id = line.listing_public_id;

        if (
            typeof id !== "string" ||
            !id.trim() ||
            seen.has(id)
        ) {
            return invalid("invalid_listing");
        }

        seen.add(id);

        const code = line.currency;
        const decimals = safeInteger(line.decimal_places);

        if (
            typeof code !== "string" ||
            !/^[A-Z]{3}$/.test(code) ||
            decimals === null ||
            decimals > 6
        ) {
            return invalid("invalid_currency");
        }

        if (currency === null) {
            currency = code;
            decimalPlaces = decimals;
        }

        if (
            currency !== code ||
            decimalPlaces !== decimals
        ) {
            return invalid("mixed_currency");
        }

        const subtotal = lineSubtotal(
            line.unit_price_minor,
            line.quantity
        );

        if (subtotal === null) {
            return invalid("invalid_price_or_quantity");
        }

        subtotalMinor += subtotal;
        itemCount += safeInteger(line.quantity);

        if (
            !Number.isSafeInteger(subtotalMinor) ||
            !Number.isSafeInteger(itemCount)
        ) {
            return invalid("overflow");
        }
    }

    return {
        valid: true,
        reason: null,
        lineCount: lines.length,
        itemCount,
        subtotalMinor,
        currency,
        decimalPlaces,
    };
}

export function canReserveCart(lines) {
    const summary = summarizeCart(lines);

    return summary.valid &&
        summary.lineCount > 0 &&
        summary.subtotalMinor > 0;
}