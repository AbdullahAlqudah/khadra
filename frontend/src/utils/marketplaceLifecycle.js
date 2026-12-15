import { safeInteger } from "./marketplacePricing.js";

export function shipmentStatus(shipment) {
    if (shipment?.delivered_at) {
        return "delivered";
    }

    if (shipment?.dispatched_at) {
        return "dispatched";
    }

    return "awaiting_dispatch";
}

export function validateDispatch(fields) {
    const carrier = typeof fields?.carrier === "string"
        ? fields.carrier.trim()
        : "";

    const trackingCode = typeof fields?.tracking_code === "string"
        ? fields.tracking_code.trim()
        : "";

    return {
        valid:
            carrier.length >= 1 &&
            carrier.length <= 100 &&
            trackingCode.length >= 1 &&
            trackingCode.length <= 100,

        data: {
            carrier,
            tracking_code: trackingCode,
        },
    };
}

export function validateReturnDecision(fields, sandboxAvailable) {
    const decision = fields?.decision;

    const note = typeof fields?.decision_note === "string"
        ? fields.decision_note.trim()
        : "";

    const allowed =
        decision === "reject" ||
        (decision === "refund" && sandboxAvailable === true);

    return {
        valid:
            allowed &&
            note.length >= 1 &&
            note.length <= 1000,

        data: {
            decision,
            decision_note: note,
            restock:
                decision === "refund" &&
                fields?.restock === true,
        },
    };
}

export function reconcileSettlement(entry) {
    const gross = safeInteger(entry?.gross_minor);
    const refund = safeInteger(entry?.refund_minor);
    const commission = safeInteger(entry?.commission_minor);
    const net = safeInteger(entry?.net_minor);

    if (
        [gross, refund, commission, net].includes(null) ||
        gross < 1 ||
        refund > gross ||
        commission > gross - refund
    ) {
        return false;
    }

    return net === gross - refund - commission;
}