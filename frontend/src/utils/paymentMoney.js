export function decimalToMinor(value, precision) {
    if (!Number.isInteger(precision)
        || precision < 0
        || precision > 6) {
        return null;
    }

    const text = String(value ?? "");

    if (!/^\d{1,15}(?:\.\d{1,6})?$/.test(text)) {
        return null;
    }

    const [whole, fraction = ""] = text.split(".");

    if (fraction.length > precision) {
        return null;
    }

    const minor = BigInt(
        whole + fraction.padEnd(precision, "0")
    ).toString();

    if (minor === "0" || minor.length > 15) {
        return null;
    }

    return minor;
}

export function minorToDecimal(value, precision) {
    if (!Number.isInteger(precision)
        || precision < 0
        || precision > 6) {
        return null;
    }

    const text = String(value ?? "");

    if (!/^(0|[1-9]\d{0,14})$/.test(text)) {
        return null;
    }

    if (precision === 0) {
        return text;
    }

    const padded = text.padStart(precision + 1, "0");

    return `${padded.slice(0, -precision)}.${padded.slice(-precision)}`;
}

export function refundableMinor(captured, refunded) {
    const total = String(captured ?? "");
    const previous = String(refunded ?? "");

    const valid = /^(0|[1-9]\d{0,14})$/;

    if (!valid.test(total) || !valid.test(previous)) {
        return null;
    }

    const remaining = BigInt(total) - BigInt(previous);

    return remaining < 0n
        ? null
        : remaining.toString();
}