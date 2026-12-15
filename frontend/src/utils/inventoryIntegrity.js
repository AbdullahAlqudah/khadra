export const MAX_STOCK_QUANTITY = 1_000_000_000_000;

export function validBalance(onHand, reserved) {
    return Number.isSafeInteger(onHand)
        && Number.isSafeInteger(reserved)
        && reserved >= 0
        && onHand >= reserved
        && onHand <= MAX_STOCK_QUANTITY;
}

export function availableStock(onHand, reserved) {
    if (!validBalance(onHand, reserved)) {
        return null;
    }

    return onHand - reserved;
}

export function canTransferStock(
    onHand,
    reserved,
    quantity
) {
    const available = availableStock(onHand, reserved);

    return available !== null
        && Number.isSafeInteger(quantity)
        && quantity > 0
        && quantity <= available;
}

export function validReceipt(
    received,
    accepted,
    rejected
) {
    return [received, accepted, rejected]
        .every(Number.isSafeInteger)
        && received > 0
        && received <= MAX_STOCK_QUANTITY
        && accepted >= 0
        && accepted <= received
        && rejected === received - accepted;
}

export function inventoryHealth(report) {
    if (
        !report
        || typeof report.healthy !== "boolean"
        || !Array.isArray(report.violations)
    ) {
        return "unknown";
    }

    if (!report.healthy || report.violations.length > 0) {
        return "attention_required";
    }

    const expired = report.warnings?.expired_held_reservations;

    if (!Number.isSafeInteger(expired) || expired < 0) {
        return "unknown";
    }

    if (Object.values(report.warnings).some(
        (value) => Number.isSafeInteger(value) && value > 0
    )) {
        return "warning";
    }

    return "healthy";
}